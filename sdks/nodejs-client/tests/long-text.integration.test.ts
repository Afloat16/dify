import type { AnnotationCreateRequest } from '../src/types/annotation'
import { Buffer } from 'node:buffer'
import { createServer } from 'node:http'
import { buffer } from 'node:stream/consumers'
import { afterAll, beforeAll, describe, expect, it } from 'vite-plus/test'
import { DifyClient } from '../src/client/base'
import { ChatClient } from '../src/client/chat'
import { isRecord } from '../src/internal/type-guards'

describe('API text fields', () => {
  const requests: Array<{ path: string; method: string; body: string }> = []
  const server = createServer((req, res) => {
    void (async () => {
      const body = (await buffer(req)).toString('utf8')
      requests.push({ path: req.url ?? '', method: req.method ?? '', body })
      const payload: unknown = JSON.parse(body)
      if (req.url === '/text-to-audio') {
        res.writeHead(200, { 'content-type': 'audio/mpeg' })
        res.end(Buffer.from([1, 2, 3]))
      } else if (isRecord(payload) && payload.response_mode === 'streaming') {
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
      const answer = 'toText' in response ? await response.toText() : response.data.answer
      expect(answer).toBe('accepted')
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
      const answer = 'toText' in response ? await response.toText() : response.data.answer
      expect(answer).toBe('accepted')
      expect(JSON.parse(requests.at(-1)!.body)).toMatchObject({ query })
    },
  )

  it('keeps the length guard for chat user identifiers', () => {
    const before = requests.length
    expect(() => chat.createChatMessage({}, 'hello', 'u'.repeat(10001))).toThrow('maximum length')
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
    it.each(['question', 'answer'] as const)(
      'sends a long %s without truncating it',
      async (field) => {
        const payload = { question: 'question', answer: 'answer', [field]: '长'.repeat(10001) }
        const response = await run(payload)

        expect(response.status).toBe(200)
        expect(requests.at(-1)).toMatchObject({ path, method })
        expect(JSON.parse(requests.at(-1)!.body)).toEqual(payload)
      },
    )
  })

  describe.each([false, true])('speech output with streaming=%s', (streaming) => {
    it.each(['object', 'positional'])(
      'sends long speech text through the %s overload',
      async (style) => {
        const text = 'x'.repeat(10001)
        const client = new DifyClient(chat.getHttpClient())
        const response = await (style === 'object'
          ? client.textToAudio({ text, user: 'reader', streaming })
          : client.textToAudio(text, 'reader', streaming))
        const audio = 'toReadable' in response ? await buffer(response.toReadable()) : response.data
        expect(audio).toEqual(Buffer.from([1, 2, 3]))
        expect(requests.at(-1)).toMatchObject({ path: '/text-to-audio', method: 'POST' })
        expect(JSON.parse(requests.at(-1)!.body)).toEqual({ text, user: 'reader', streaming })
      },
    )
  })

  it('keeps the generic length guard for speech voice identifiers', async () => {
    const client = new DifyClient(chat.getHttpClient())
    const before = requests.length
    await expect(
      client.textToAudio({
        text: 'x'.repeat(10001),
        user: 'reader',
        voice: 'v'.repeat(10001),
      }),
    ).rejects.toThrow("Parameter 'voice' exceeds maximum length")
    expect(requests).toHaveLength(before)
  })
})
