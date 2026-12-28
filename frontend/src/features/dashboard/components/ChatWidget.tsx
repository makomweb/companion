import { useState, useRef, useEffect } from 'react'
import { Send, Loader, CheckCircle2, XCircle } from 'lucide-react'
import ReactMarkdown from 'react-markdown'
import { readEventStream } from './readEventStream'

interface Message {
  id: string
  type: 'user' | 'assistant'
  content: string
  createdAt: string
}

interface ApprovalAction {
  id: string
  name: string
  description?: string
  reason?: string
}

interface ApprovalRequest {
  id: string
  request_id: string
  interrupt_id: number
  message: string
  actions: ApprovalAction[]
  decisions?: Record<string, 'approve' | 'reject'>
  assistant_message_id?: string
}

function generateThreadId(): string {
  if (typeof window !== 'undefined' && window.crypto?.randomUUID) {
    return crypto.randomUUID()
  }
  return `${Date.now()}_${Math.random().toString(36).substring(2, 9)}`
}

function formatMessageTime(value: string, now = new Date()): string {
  const date = new Date(value)
  const isToday =
    date.getFullYear() === now.getFullYear() &&
    date.getMonth() === now.getMonth() &&
    date.getDate() === now.getDate()

  return new Intl.DateTimeFormat('de-DE', {
    ...(isToday ? {} : { day: '2-digit', month: '2-digit', year: 'numeric' }),
    hour: '2-digit',
    minute: '2-digit',
  }).format(date)
}

export function ChatWidget() {
  const [messages, setMessages] = useState<Message[]>([])
  const [input, setInput] = useState('')
  const [isLoading, setIsLoading] = useState(false)
  const [threadId] = useState(generateThreadId)
  const [pendingApproval, setPendingApproval] = useState<ApprovalRequest | null>(null)
  const messagesEndRef = useRef<HTMLDivElement>(null)
  const inputRef = useRef<HTMLInputElement>(null)

  const scrollToBottom = () => {
    if (messagesEndRef.current && typeof messagesEndRef.current.scrollIntoView === 'function') {
      messagesEndRef.current.scrollIntoView({ behavior: 'smooth' })
    }
  }

  useEffect(() => {
    scrollToBottom()
  }, [messages, pendingApproval])

  useEffect(() => {
    if (!isLoading && !pendingApproval) {
      inputRef.current?.focus()
    }
  }, [isLoading, pendingApproval])

  const handleSendMessage = async (e: React.FormEvent) => {
    e.preventDefault()

    if (!input.trim() || isLoading) {
      return
    }

    const messageText = input
    const userMessage: Message = {
      id: `msg_${Date.now()}`,
      type: 'user',
      content: messageText,
      createdAt: new Date().toISOString(),
    }

    setMessages((prev) => [...prev, userMessage])
    setInput('')
    setIsLoading(true)

    try {
      const response = await fetch(
        `${import.meta.env.VITE_API_URL || 'http://localhost:8080'}/api/chat`,
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          credentials: 'include',
          body: JSON.stringify({
            message: messageText,
            thread_id: threadId,
          }),
        },
      )

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`)
      }

      const assistantMessageId = `msg_${Date.now()}_assistant`
      let assistantContent = ''

      // Add empty assistant message first
      setMessages((prev) => [
        ...prev,
        {
          id: assistantMessageId,
          type: 'assistant',
          content: '',
          createdAt: new Date().toISOString(),
        },
      ])

      await readEventStream(response, (data) => {
        if (data.type === 'approval' && data.request_id && data.interrupt_id && data.message && data.actions) {
          setPendingApproval({
            id: `approval_${Date.now()}`,
            request_id: data.request_id,
            interrupt_id: data.interrupt_id,
            message: data.message,
            actions: data.actions,
            decisions: {},
            assistant_message_id: assistantMessageId,
          })
          return
        }

        if (data.type === 'error') {
          assistantContent = data.title
            ? `⚠️ ${data.title}\n${data.content}`
            : `❌ Fehler: ${data.content}`
          setMessages((prev) => {
            const updated = [...prev]
            const assistantMessage = updated.find((message) => message.id === assistantMessageId)
            if (assistantMessage) {
              assistantMessage.content = assistantContent
            }
            return updated
          })
          return
        }

        if (data.type === 'text' && data.content) {
          assistantContent += data.content
          setMessages((prev) => {
            const updated = [...prev]
            const assistantMessage = updated.find((message) => message.id === assistantMessageId)
            if (assistantMessage) {
              assistantMessage.content = assistantContent
            }
            return updated
          })
        }
      })
    } catch (error) {
      const errorMessage: Message = {
        id: `msg_${Date.now()}_error`,
        type: 'assistant',
        content: `❌ Fehler: ${error instanceof Error ? error.message : 'Verbindung fehlgeschlagen'}`,
        createdAt: new Date().toISOString(),
      }
      setMessages((prev) => [...prev, errorMessage])
    } finally {
      setIsLoading(false)
    }
  }

  const handleApproval = async (approval: ApprovalRequest, decision: Record<string, 'approve' | 'reject'>) => {
    setIsLoading(true)

    try {
      const response = await fetch(
        `${import.meta.env.VITE_API_URL || 'http://localhost:8080'}/api/chat`,
        {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          credentials: 'include',
          body: JSON.stringify({
            thread_id: threadId,
            request_id: approval.request_id,
            interrupt_id: approval.interrupt_id,
            decisions: decision,
          }),
        },
      )

      if (!response.ok) {
        throw new Error('Approval submission failed')
      }

      // Clear pending approval
      setPendingApproval(null)

      const assistantMessageId = approval.assistant_message_id ?? `msg_${Date.now()}_assistant`
      let assistantContent = messages.find((message) => message.id === assistantMessageId)?.content ?? ''

      setMessages((prev) => {
        if (prev.some((message) => message.id === assistantMessageId)) {
          return prev
        }
        return [
          ...prev,
          {
            id: assistantMessageId,
            type: 'assistant',
            content: '',
            createdAt: new Date().toISOString(),
          },
        ]
      })

      await readEventStream(response, (data) => {
        if (data.type === 'text' && data.content) {
          assistantContent += data.content
          setMessages((prev) => {
            const updated = [...prev]
            const assistantMessage = updated.find((message) => message.id === assistantMessageId)
            if (assistantMessage) {
              assistantMessage.content = assistantContent
            }
            return updated
          })
        }

        if (data.type === 'approval' && data.request_id && data.interrupt_id && data.message && data.actions) {
          setPendingApproval({
            id: `approval_${Date.now()}`,
            request_id: data.request_id,
            interrupt_id: data.interrupt_id,
            message: data.message,
            actions: data.actions,
            decisions: {},
            assistant_message_id: assistantMessageId,
          })
        }

        if (data.type === 'error') {
          assistantContent = data.title
            ? `⚠️ ${data.title}\n${data.content}`
            : `❌ Fehler: ${data.content}`
          setMessages((prev) => {
            const updated = [...prev]
            const assistantMessage = updated.find((message) => message.id === assistantMessageId)
            if (assistantMessage) {
              assistantMessage.content = assistantContent
            }
            return updated
          })
        }
      })
    } catch (error) {
      console.error('Approval error:', error)
      const errorMessage: Message = {
        id: `msg_${Date.now()}_error`,
        type: 'assistant',
        content: `❌ Fehler: ${error instanceof Error ? error.message : 'Approval fehlgeschlagen'}`,
        createdAt: new Date().toISOString(),
      }
      setMessages((prev) => [...prev, errorMessage])
    } finally {
      setIsLoading(false)
    }
  }

  const handleActionDecision = (approval: ApprovalRequest, actionId: string, decision: 'approve' | 'reject') => {
    const updated = { ...approval }
    updated.decisions = { ...(updated.decisions || {}) }
    updated.decisions[actionId] = decision

    // If all actions are decided, submit
    if (Object.keys(updated.decisions).length === updated.actions.length) {
      handleApproval(updated, updated.decisions)
    } else {
      setPendingApproval(updated)
    }
  }

  return (
    <div className="flex flex-col h-full bg-white rounded-lg border border-slate-200 shadow-sm overflow-hidden">
      {/* Messages Area */}
      <div className="flex-1 overflow-y-auto p-4 md:p-6 space-y-4 bg-gradient-to-b from-slate-50 to-white">
        {messages.length === 0 ? (
          <div className="flex items-center justify-center h-full text-center">
            <div>
              <p className="text-4xl mb-3">👋</p>
              <p className="text-sm md:text-base text-slate-600">Start a conversation</p>
            </div>
          </div>
        ) : (
          messages.map((message) => (
            <div
              key={message.id}
              className={`flex flex-col gap-1 ${message.type === 'user' ? 'items-end' : 'items-start'}`}
            >
              <div
                className={`max-w-xs sm:max-w-sm md:max-w-md px-4 py-2 rounded-lg text-sm break-words ${
                  message.type === 'user'
                    ? 'bg-blue-500 text-white rounded-br-none'
                    : 'bg-slate-100 text-slate-900 border border-slate-200 rounded-bl-none'
                }`}
              >
                {message.type === 'assistant' ? (
                  <ReactMarkdown
                    components={{
                      a: ({ children }) => <span>{children}</span>,
                      img: () => null,
                      h1: ({ children }) => <h1 className="text-lg font-bold mb-2">{children}</h1>,
                      h2: ({ children }) => <h2 className="text-base font-bold mb-2">{children}</h2>,
                      h3: ({ children }) => <h3 className="text-sm font-bold mb-1">{children}</h3>,
                      p: ({ children }) => <p className="mb-2 last:mb-0">{children}</p>,
                      ul: ({ children }) => <ul className="list-disc pl-5 mb-2">{children}</ul>,
                      ol: ({ children }) => <ol className="list-decimal pl-5 mb-2">{children}</ol>,
                      li: ({ children }) => <li className="mb-1">{children}</li>,
                      blockquote: ({ children }) => (
                        <blockquote className="border-l-2 border-slate-300 pl-3 italic">{children}</blockquote>
                      ),
                      code: ({ children, className }) =>
                        className ? (
                          <code className="block whitespace-pre-wrap rounded bg-slate-200 p-2 text-xs overflow-x-auto">{children}</code>
                        ) : (
                          <code className="rounded bg-slate-200 px-1 py-0.5 text-xs">{children}</code>
                        ),
                    }}
                  >
                    {message.content}
                  </ReactMarkdown>
                ) : (
                  message.content
                )}
              </div>
              <time
                dateTime={message.createdAt}
                title={new Date(message.createdAt).toLocaleString('de-DE')}
                className="px-1 text-[11px] text-slate-400 tabular-nums"
              >
                {formatMessageTime(message.createdAt)}
              </time>
            </div>
          ))
        )}

        {/* Approval Request UI */}
        {pendingApproval && (
          <div className="bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
            <p className="font-semibold text-blue-900 mb-3">{pendingApproval.message}</p>
            <div className="space-y-2">
              {pendingApproval.actions.map((action) => {
                const isDecided = pendingApproval.decisions?.[action.id]
                return (
                  <div key={action.id} className="flex items-start justify-between bg-white p-3 rounded border border-blue-200">
                    <div className="flex-1">
                      <p className="font-medium text-slate-900">{action.name}</p>
                      {action.reason && <p className="text-xs text-slate-600 mt-1">{action.reason}</p>}
                      {action.description && <p className="text-xs text-slate-700 mt-1">{action.description}</p>}
                    </div>
                    <div className="flex gap-2 ml-3 flex-shrink-0">
                      {isDecided === 'approve' ? (
                        <div className="flex items-center gap-1 text-green-600">
                          <CheckCircle2 className="w-5 h-5" />
                          <span className="text-xs font-medium">✓</span>
                        </div>
                      ) : isDecided === 'reject' ? (
                        <div className="flex items-center gap-1 text-red-600">
                          <XCircle className="w-5 h-5" />
                          <span className="text-xs font-medium">✗</span>
                        </div>
                      ) : (
                        <>
                          <button
                            onClick={() => handleActionDecision(pendingApproval, action.id, 'approve')}
                            className="px-3 py-1 bg-green-500 hover:bg-green-600 text-white text-xs rounded font-medium transition-colors"
                          >
                            Allow
                          </button>
                          <button
                            onClick={() => handleActionDecision(pendingApproval, action.id, 'reject')}
                            className="px-3 py-1 bg-red-500 hover:bg-red-600 text-white text-xs rounded font-medium transition-colors"
                          >
                            Deny
                          </button>
                        </>
                      )}
                    </div>
                  </div>
                )
              })}
            </div>
          </div>
        )}

        {isLoading && !pendingApproval && (
          <div className="flex justify-start">
            <div className="bg-slate-100 border border-slate-200 text-slate-900 rounded-lg rounded-bl-none px-4 py-2">
              <div className="flex items-center gap-2">
                <div className="w-2 h-2 bg-slate-400 rounded-full animate-bounce" />
                <div className="w-2 h-2 bg-slate-400 rounded-full animate-bounce delay-100" />
                <div className="w-2 h-2 bg-slate-400 rounded-full animate-bounce delay-200" />
              </div>
            </div>
          </div>
        )}
        <div ref={messagesEndRef} />
      </div>

      {/* Input Area */}
      <div className="border-t border-slate-200 bg-white p-4 md:p-6 flex-shrink-0">
        <form onSubmit={handleSendMessage} className="flex gap-2">
          <input
            ref={inputRef}
            type="text"
            value={input}
            onChange={(e) => setInput(e.target.value)}
            placeholder="Enter message..."
            disabled={isLoading || pendingApproval !== null}
            className="flex-1 px-4 py-2 md:py-3 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent disabled:bg-slate-100 disabled:cursor-not-allowed transition-all"
          />
          <button
            type="submit"
            disabled={isLoading || !input.trim() || pendingApproval !== null}
            className="px-4 py-2 md:py-3 bg-blue-500 hover:bg-blue-600 disabled:bg-slate-300 disabled:cursor-not-allowed text-white rounded-lg transition-colors font-medium text-sm flex-shrink-0 flex items-center justify-center gap-2"
          >
            {isLoading ? <Loader className="w-4 h-4 animate-spin" /> : <Send className="w-4 h-4" />}
            <span className="hidden sm:inline">{isLoading ? 'Sending...' : 'Send'}</span>
          </button>
        </form>
      </div>
    </div>
  )
}



