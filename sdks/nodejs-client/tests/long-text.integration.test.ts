import { Buffer } from 'node:buffer'
import { createServer } from 'node:http'
import { afterAll, beforeAll, describe, expect, it } from 'vite-plus/test'
import { ChatClient } from '../src/client/chat'
import type { AnnotationCreateRequest } from '../src/types/annotation'

describe('API text fields', () => {
  const requests: Array<{ path: string; method: string; body: string }> = []
  const server = createServer((req, res) => {
    void (async () => {
      const chunks: Buffer[] = []
      for await (const chunk of req) {
        chunks.push(Buffer.isBuffer(chunk) ? chunk : Buffer.from(chunk))
      }
      const body = Buffer.concat(chunks).toString('utf8')
      requests.push({ path: req.url ?? '', method: req.method ?? '', body })
      const payload: Record<string, unknown> = JSON.parse(body)
      if (payload.response_mode === 'streaming') {
        res.writeHead(200, { 'content-type': 'text/event-stream' })
        res.end('data: {"answer":"accepted"}\n\n')
      } else {
        res.writeHead(200, { 'content-type': 'application/json' })
        res.end(JSON.stringify({ answer: 'accepted' }))
      }
    })().catch(() => {
      res.writeHead(500)
      res.end()
    })
  })

  let chat: ChatClient
  beforeAll(async () => {
    await new Promise<void>((resolve) => server.listen(0, '127.0.0.1', resolve))
    const address = server.address()
    if (!address || typeof address === 'string') {
      throw new Error('Expected a TCP server address')
    }
    chat = new ChatClient({
      apiKey: 'test',
      baseUrl: `http://127.0.0.1:${address.port}`,
      maxRetries: 0,
    })
  })
  afterAll(async () => {
    await new Promise<void>((resolve, reject) => {
      server.close((error) => (error ? reject(error) : resolve()))
    })
  })

  it.each(['blocking', 'streaming'] as const)(
    'sends a long chat prompt through the object overload in %s mode',
    async (responseMode) => {
      const query = '长'.repeat(10001)
      const response = await chat.createChatMessage({
        inputs: { topic: 'preserved' },
        query,
        user: 'reader',
        response_mode: responseMode,
      })
      if ('toText' in response) {
        expect(await response.toText()).toBe('accepted')
      } else {
        expect(response.data.answer).toBe('accepted')
      }
      expect(requests.at(-1)).toMatchObject({ path: '/chat-messages', method: 'POST' })
      expect(JSON.parse(requests.at(-1)!.body)).toEqual({
        inputs: { topic: 'preserved' },
        query,
        user: 'reader',
        response_mode: responseMode,
      })
    },
  )

  it.each([false, true])(
    'sends a long chat prompt through the positional overload with streaming=%s',
    async (streaming) => {
      const query = 'x'.repeat(10001)
      const response = await chat.createChatMessage({}, query, 'reader', streaming)
      if ('toText' in response) {
        expect(await response.toText()).toBe('accepted')
      } else {
        expect(response.data.answer).toBe('accepted')
      }
      expect(JSON.parse(requests.at(-1)!.body).query).toBe(query)
    },
  )

  it('keeps the length guard for chat user identifiers', () => {
    const before = requests.length
    expect(() => chat.createChatMessage({}, 'hello', 'u'.repeat(10001))).toThrow(
      'maximum length',
    )
    expect(requests).toHaveLength(before)
  })

  const annotationActions = [
    {
      name: 'creating',
      path: '/apps/annotations',
      method: 'POST',
      run: (request: AnnotationCreateRequest) => chat.createAnnotation(request),
    },
    {
      name: 'updating',
      path: '/apps/annotations/annotation-1',
      method: 'PUT',
      run: (request: AnnotationCreateRequest) => chat.updateAnnotation('annotation-1', request),
    },
  ]

  describe.each(annotationActions)('$name an annotation', ({ path, method, run }) => {
    it.each(['question', 'answer'] as const)('sends a long %s without truncating it', async (field) => {
      const payload = { question: 'question', answer: 'answer', [field]: '长'.repeat(10001) }
      const response = await run(payload)

      expect(response.status).toBe(200)
      expect(requests.at(-1)).toMatchObject({ path, method })
      expect(JSON.parse(requests.at(-1)!.body)).toEqual(payload)
    })
  })
})
