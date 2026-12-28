interface StreamEvent {
  type: 'text' | 'approval' | 'error' | 'done'
  content?: string
  request_id?: string
  interrupt_id?: number
  message?: string
  actions?: {
    id: string
    name: string
    description?: string
    reason?: string
  }[]
  title?: string
}

export async function readEventStream(
  response: Response,
  onEvent: (event: StreamEvent) => void,
): Promise<void> {
  if (!response.body) {
    throw new Error('The server returned an empty stream')
  }

  const reader = response.body.getReader()
  const decoder = new TextDecoder()
  let buffer = ''

  const emitFrame = (frame: string) => {
    const data = frame
      .split(/\r?\n/)
      .filter((line) => line.startsWith('data:'))
      .map((line) => line.slice(5).trimStart())
      .join('\n')

    if (data !== '') {
      onEvent(JSON.parse(data) as StreamEvent)
    }
  }

  const emitCompleteFrames = () => {
    let separator = buffer.search(/\r?\n\r?\n/)
    while (separator >= 0) {
      const match = buffer.slice(separator).match(/^\r?\n\r?\n/)
      if (!match) {
        break
      }

      emitFrame(buffer.slice(0, separator))
      buffer = buffer.slice(separator + match[0].length)
      separator = buffer.search(/\r?\n\r?\n/)
    }
  }

  try {
    let reading = true
    while (reading) {
      const { done, value } = await reader.read()
      if (done) {
        reading = false
        continue
      }

      buffer += decoder.decode(value, { stream: true })
      emitCompleteFrames()
    }

    buffer += decoder.decode()
    emitCompleteFrames()
    if (buffer.trim() !== '') {
      emitFrame(buffer)
    }
  } finally {
    reader.releaseLock()
  }
}
