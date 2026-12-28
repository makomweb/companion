import { describe, it, expect } from 'vitest'
import { render, screen } from '@testing-library/react'
import { ChatWidget } from './ChatWidget'
import { readEventStream } from './readEventStream'

describe('ChatWidget', () => {
  it('renders chat widget', () => {
    const { container } = render(<ChatWidget />)
    expect(container).toBeTruthy()
  })

  it('renders welcome message when no messages', () => {
    render(<ChatWidget />)
    expect(screen.getByText(/Start a conversation/i)).toBeTruthy()
  })

  it('renders input field for messages', () => {
    render(<ChatWidget />)
    expect(screen.getByPlaceholderText(/Enter message/i)).toBeTruthy()
  })

  it('renders send button', () => {
    render(<ChatWidget />)
    const buttons = screen.getAllByRole('button')
    // First button is send button (second is refresh in health status)
    expect(buttons.length).toBeGreaterThan(0)
    expect(buttons[0]).toBeTruthy()
  })

  it('reads SSE events split across network chunks', async () => {
    const chunks = [
      'data: {"type":"text","content":"Hel',
      'lo"}\n\nda',
      'ta: {"type":"done"}\n\n',
    ]
    const encoder = new TextEncoder()
    const response = new Response(
      new ReadableStream({
        start(controller) {
          chunks.forEach((chunk) => controller.enqueue(encoder.encode(chunk)))
          controller.close()
        },
      }),
    )
    const events: string[] = []

    await readEventStream(response, (event) => events.push(event.type))

    expect(events).toEqual(['text', 'done'])
  })
})
