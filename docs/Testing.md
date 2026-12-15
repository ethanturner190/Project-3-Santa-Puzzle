# Testing

Version tested: SantaPuzzle 1.7.zip (final). I first tested 1.4, found 2 bugs, and Joe fixed them in 1.7. The "Failed on 1.4" notes below show what was broken before.

## Where I tested
| Where | Setup | Status |
|---|---|---|
| Local | PHP 8.3.6 built in server, MariaDB 10.11 with our `schema.sql`, Chrome 158 (I scripted the clicks with Playwright), Node v22. Ran on Dec 14, 2026 | Done |
| Codd | https://codd.cs.gsu.edu/~jturner178/WEB/PW/PW3/index.php with our assigned MariaDB database | Started Dec 14, 2026. Connection and registration done, the rest still pending |

Local results show the code works, but they don't prove Codd works. So everything in the Codd column stays pending until we actually run it there.

## Quick checks
| Check | How | Result |
|---|---|---|
| Engine rules | `node tests/engine_test.js` | Passed (invalid move, proposal board, 600 shuffles, adaptive math) |
| PHP syntax | `php -l` on all 7 PHP files | Passed, no errors |
| Shuffle comparison | `node tests/shuffle_compare.js 200 4` | Done, results are in the journal |
| API checks | `python3 tests/api_test_local.py` (local test database only) | 1.4: 37/39. 1.7: 39/39 |
| Browser checks | Playwright script, as a guest and logged in | 1.4: 32/34 (the 2 bugs). 1.7: 33/34 (only the missing favicon) |

## Results
| Test | Should happen | Local | Codd |
|---|---|---|---|
| Proposal board 1..13,14,0,15, click index 15 | Solved in 1 move | Passed (engine test) | n/a |
| Same board, click index 0 | Nothing changes | Passed (engine test) | n/a |
| All sizes and difficulties | Always solvable | Passed, 600 shuffles | n/a |
| Adaptive math | Right difficulty | Passed (engine test) | n/a |
| Click a tile that can't move | Message shows, moves stay at 0 | Passed | Pending |
| Click a tile that can move | Counts as 1 move | Passed | Pending |
| Reset | Back to the starting board, 0 moves | Passed | Pending |
| Arrow keys and Tab + Enter | Tile moves, focus stays on the board | Passed | Pending |
| Hint | 1 tile lights up, runs out after 3 on easy | Passed | Pending |
| Preview | Picture shows and goes away after 5 seconds | Passed | Pending |
| Magic | Uses 1 token and makes 1 move | Passed | Pending |
| Day / Night | Theme switches and saves when logged in | Passed (database showed `night`) | Pending |
| 3x3, 6x6, 8x8, 10x10 | Right number of tiles | Passed | Pending |
| Phone width (390px), 4x4 and 10x10 | No sideways scrolling | Passed (10x10 tiles are 32px) | Pending |
| Desktop (1440px) | Looks right | Passed (screenshots) | Pending |
| Reduced motion turned on | No sliding animation | Passed | Pending |
| Guest wins | Win message, gifts, magic, story moves forward | Passed | Pending |
| Guest reloads | Guest rewards are gone | Passed | Pending |
| Codd database connection from the website | Site connects to MariaDB | n/a | Passed (after giving Apache read access to the config file with an ACL) |
| All 3 tables created on Codd | santa_users, santa_games, santa_gifts exist | n/a | Passed |
| Register, log in, wrong password, log out | All work, wrong password gets rejected | Passed | Register passed (2 accounts saved in MariaDB). Login, wrong password and logout pending |
| Username already taken | Rejected with a message | Passed | Pending |
| Username or token sent as an array | Rejected, no PHP warning | Passed | Pending |
| Start a game without logging in | 401 | Passed | Pending |
| Bad token | 403 | Passed | Pending |
| Size 5, or size sent as text | 400 | Passed | Pending |
| Wrong method (PUT on game.php, POST on scores_list.php) | 405 | Passed | Pending |
| Move the blank, index out of range, index as text, old move count | 409 and the row doesn't change | Passed, row stayed `active 0 []` | Pending |
| Save a game that isn't solved | Rejected | Passed (400) | Pending |
| Another user tries to move my game | Rejected | Passed (409) | Pending |
| Too many hints (normal allows 2) | 3rd hint gets 409 | Passed | Pending |
| Magic with 0 tokens | 409 | Passed | Pending |
| Logged in 4x4 win saves | Row is `solved` with moves and time | Passed (see below) | Pending |
| Saved time is right | Close to how long it really took | **Failed on 1.4** (2 seconds saved as 18002). Passed on 1.7 | Pending |
| Save the same game twice | Rejected | Passed (409) | Pending |
| Story order | Sleigh early doesn't count, Workshop then Village does | Passed | Pending |
| Reload after winning | Gifts and magic are still there | Passed | Pending |
| Adaptive after 3 fast games and 1 abandoned | Picks hard and ignores the abandoned one | **Failed on 1.4** (picked easy because of the time bug). Passed on 1.7 | Pending |
| Reload the page while logged in | No game gets abandoned | **Failed on 1.4** (1 abandoned game per reload). Passed on 1.7 (0 games after load and reload) | Pending |
| Refresh scores | JSON with scores, popularity and timing | Passed (200, server 2.68 ms, round trip 20 ms) | Pending |
| My stats by size and history | Numbers match the saved games | Passed (matches the database) | Pending |
| Database down (`PUZZLE_DB_FAIL=1`) | scores_list gives 503 and the page shows an error | Passed | Pending |
| Console errors | None | Only a missing favicon.ico (404), doesn't hurt anything | Pending |

## Codd notes
- At first PHP connected from the terminal but not from the website. The website runs as Apache, and Apache couldn't read our private config file. We gave Apache read access to just that file with an ACL, and then registration worked.
- Still to do on Codd: make sure the ACL setup is safe on a shared server, and test saving a finished game.

## Bigger shuffles on big boards (1.7)
`node tests/shuffle_compare.js 200 10` on 1.7: all 200 legal shuffles were solvable on every difficulty, and all 200 boards were different. Even 10x10 hard (192 shuffle moves) only took about 1.4 ms per board, so the extra shuffling doesn't slow anything down.

## What the database looked like (local, with the fix)
```text
username  mode   size  difficulty  moves  seconds_elapsed  status
elf_joe   mode1  4     easy        5      4                solved
elf_joe   mode2  3     normal      12     5                solved
elf_joe   mode1  4     normal      12     7                solved
elf_sho   mode1  4     easy        1      2                solved
elf_sho   mode3  6     easy        5      2                solved
elf_sho   mode3  4     easy        0      0                abandoned
elf_sho   mode3  4     easy        0      0                active
```
These are just test accounts I made locally. In the video we run the same kind of query on Codd.

## Feature evidence
| Feature | How you trigger it | Where it's stored | How to check it | Edge case | Local proof | Built by |
|---|---|---|---|---|---|---|
| Pictures and sizes | Pick them, New Game | JS board and saved game | Board shows up | Size 5 gets 400 | 05_10x10_village_1440.png, 06_6x6_sleigh_1440.png | Joe |
| Moves, shuffle, reset | Click, New Game, Reset | engine.js and saved game | Move count, move_log in the database | Bad or old move gets 409 | API and browser checks | Joe |
| Timer and winning | Start and solve | JS timer and saved game | Saved seconds | Unsolved save rejected | 11_completed_signed_in_1440.png | Joe |
| Adaptive difficulty | 3 wins, 1 abandoned | santa_games and level() | Next game is hard | Abandoned game ignored | API check (with fix) | Joe |
| Hint and preview | Buttons | Limits on the game | Count goes down | Out of hints gets 409 | 02_hint_preview_1440.png | Joe |
| Audio and accessibility | Music button, keyboard, resizing | Browser | Focus and layout | Reduced motion, 390px | 07_main_390.png, 08_10x10_390.png | Joe |
| Theme | Win or toggle | santa_users.theme | Reload | 60 second cutoff | 04_night_theme_1440.png | Joe |
| Gifts | Win | santa_gifts | Reload | No duplicate gifts | Browser reload check | Joe |
| Magic | Earn and use | santa_users.magic | Reload | 0 tokens gets 409 | API check | Joe |
| Story | Win in order | santa_users.story | Reload | Sleigh early doesn't count | API check | Joe |
| Accounts | Register, log in, log out | santa_users and session | Reload | Array input, taken username | 10_account_1440.png | Joe |
| Scores and popularity | Refresh scores | scores_list.php | JSON and table | Database down 503, wrong method 405 | 12_leaderboard_1440.png, 13_db_failure_leaderboard.png | Joe |
| My stats | Open leaderboard logged in | leaderboard.php | Matches database rows | No games shows N/A | 12_leaderboard_1440.png | Joe |
| Timing | Refresh scores | PHP and browser | Status and ms | Failed request message | 12_leaderboard_1440.png | Joe |

## Before and after the fixes
**Time bug.** Before: `Saved seconds close to real time (2s) | seconds_elapsed=18002`, failed. After (1.7): `seconds_elapsed=2`, passed. The fix is in the 1.7 commit on GitHub.

**Reload bug.** Before: `Reloading page does NOT abandon a game | abandoned rows after one reload = 1`, failed. After: 0 games after loading and reloading, and 1 active game after clicking New Game, passed.
