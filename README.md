# AI Support Assistant

A support assistant that answers **only** from a company knowledge base, shows which articles each answer came from, scores its own confidence, and opens a support ticket when it does not know instead of guessing.

Built with Laravel 13 and PHP 8.3. SQLite for the demo, MySQL-compatible migrations. Hand-written stylesheet, no CDN and no build step.

## Read this first: which model does the demo use?

**The demo uses no language model at all.** Out of the box both AI drivers are local, deterministic implementations:

| Role | Interface | Demo driver (`local`) | Real driver (`openai`) |
|---|---|---|---|
| Embeddings | `App\Contracts\EmbeddingDriver` | `HashedEmbeddingDriver`: every term is hashed into a 1024-slot vector (the hashing trick), compared by cosine similarity. Lexical overlap only, no understanding of meaning or synonyms. | `OpenAiEmbeddingDriver`: HTTP adapter for an OpenAI-compatible `/embeddings` endpoint. |
| Answers | `App\Contracts\ChatDriver` | `ExtractiveChatDriver`: picks the sentences of the retrieved passages that share the most terms with the question and joins them in their original order. It generates nothing. | `OpenAiChatDriver`: HTTP adapter for an OpenAI-compatible `/chat/completions` endpoint, temperature 0, system prompt restricting it to the numbered passages. |

The chat page always prints which driver composed an answer ("Local extractive composer (no language model)"). The local drivers exist so the app runs and is fully testable with no API key and no network. They are not presented as a real model, and the real adapters are **never called in the demo**. Their request shape is verified in the test suite against a faked HTTP client, but they have not been run against a live endpoint.

### Switching to the real driver

Set these in `.env`, then rebuild the index, because vectors from different embedding models are not comparable:

```
ASSISTANT_EMBEDDING_DRIVER=openai
ASSISTANT_CHAT_DRIVER=openai
OPENAI_API_KEY=...                       # read from the environment only
OPENAI_BASE_URL=https://api.openai.com/v1   # or any OpenAI-compatible server
OPENAI_EMBEDDING_MODEL=text-embedding-3-small
OPENAI_CHAT_MODEL=gpt-4o-mini
php artisan kb:reindex
```

Real embeddings score on a different scale than the local ones, so tune `ASSISTANT_CONFIDENCE_THRESHOLD` against your own questions. Every chunk stores the identifier of the embedding model that produced it. Chunks from another model are ignored by retrieval until `kb:reindex` has run, so a half-switched setup answers nothing rather than comparing the wrong vectors. The two drivers can be switched independently.

If a model call fails, nothing is stored and the visitor sees a retry message. The assistant never falls back to a made-up answer.

## How a question is handled

1. **Ingest.** Saving an article (admin screen or seeder) splits the body into passages of at most 300 characters (paragraphs kept whole when they fit, then sentences), embeds each one with the article title as context, and replaces the old passages in one transaction.
2. **Retrieve.** The question is embedded and compared to every passage of *published* articles by cosine similarity. The scan runs in PHP, which suits a knowledge base of a few thousand passages. A larger one would need a vector index.
3. **Confidence.** The confidence of an answer is the cosine score of the best passage, shown as a percentage on every answer.
4. **Decide.** At or above the threshold (default 0.30) the top passages above the threshold, at most three, go to the chat driver. The answer is stored with a citation per article (link, match score, passage excerpt).
5. **Escalate.** Below the threshold the assistant says it does not know and opens a ticket carrying the question, the attempted retrieval (top passages and scores) and the low confidence. The ticket is flagged *Escalated from assistant*. The same question asked again (case, spacing and punctuation ignored) while its ticket is open adds to that ticket's *asked* counter instead of creating a second one.

## Screens

- `/` the assistant chat, with citations, confidence bars and escalation notices. No sign-in needed. A visitor's conversation lives in one session until they start a new one.
- `/kb` and `/kb/{slug}` the public knowledge base, where citations link to.
- `/admin` dashboard: answer rate, open tickets, top gaps.
- `/admin/articles` KB admin: create, edit, delete, see indexed passages and **which questions each article actually answered**.
- `/admin/tickets` escalated tickets, filter by status, resolve and reopen.
- `/admin/unanswered` the gap report: escalated questions, most asked first.
- `/admin/conversations` a log per visitor session.

Admins manage articles. Agents can read articles and work tickets (`ArticlePolicy`, `TicketPolicy`).

## Run it

```
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Seeded staff accounts (password `demo-password`): `admin@harborhosting.test` (admin) and `agent@harborhosting.test` (agent). The seeded knowledge base belongs to Harbor Hosting, a fictional web host, with nine articles.

Questions to try. Answered: *How do I reset my password?*, *Can I connect my own domain name?*, *How do I rotate the webhook signing secret?* Escalated: *What is the weather in Paris?*, *Do you offer phone support on weekends?*

## Tests

```
php artisan test
```

Covers: citation on an answerable question, off-topic escalation creating exactly one ticket with the confidence and retrieval recorded, the same question twice, a repeat after resolution, chunking limits and retrieval of a passage from the middle of a long article, confidence ordering between two articles, unpublished articles never used, answers built only from cited text, the unanswered-questions report, dashboard maths, conversation log, policies, validation, reindexing after a driver switch, and both HTTP drivers asserted request-by-request against a faked HTTP client (URL, bearer header, body, error handling, missing key without any network call).

## Known limits

- The local embeddings are lexical. A question that shares few words with the article (for example "how long are backups kept" against a passage that says "kept for 30 days") can score below the threshold and escalate even though the answer exists. That is the cost of a no-model demo, and it is why the real driver exists. Writing the question's words into the article, or lowering the threshold, are the local workarounds.
- The retrieval scan loads all passages of the active embedding model into PHP per question.
- Citations link to the whole article, not to the passage.
- Tickets have no assignment, replies or email. They record why the assistant escalated, which is what the spec asks for.

Abdallah Elhasany | عبدالله الحسني
