# Evidence 1 — Authentication rate limit

Result: PASS in automated Laravel feature tests. Five failed requests trigger HTTP 429; further attempts are rejected; authentication succeeds after the 60-second window. See `../automated-test-results.txt`.

Browser screenshots were not captured. The automated test used an isolated test account, not a production account. Requested PNGs remain outstanding.
