# Demo dialogue

The local seeder asks `Dialogue::thread()` for one eight-message conversation at a time. It assigns real participant IDs, times, storage paths, edits and a subset of the proposed replies and reactions in `Episodes`. The dialogue layer reads local UTF-8 files only. It never writes messages or chooses a real account.

Use a separate nonnegative episode counter for each combination of topic, language, chat kind and requested medium. Keep the seed fixed across a run and a resume. Each pass visits all scripts in its pool once, in a new seeded order. A direct lookup gives the same result regardless of which episodes were generated earlier.

The ten topic files currently contain 488 scripts, 568 saved notes, 873 private wording alternatives and 286 explicit quote targets. The checker below recounts them. The host can also schedule linked chapters from [GroupProjects](../GroupProjects.php), [private conversations](../PrivateDialogue.php) and [listings](../Marketplace.php) with their own participants and media.

## Editing the scripts

Each topic has one text file. Leave one blank line between scripts. Start with a language code (`ru`, `lt`, `en`, `pl` or `uk`) and optionally a media slot. Write eight lines of natural dialogue. Keep the main exchange complete by the seventh line, since an upload takes one of the eight message slots.

| Header | Meaning |
| --- | --- |
| `ru` | Russian conversation without a dedicated attachment |
| `lt 3` | Lithuanian conversation about the third photograph |
| `en 9` | English conversation about the topic document |
| `pl 10` | Polish conversation about the silent animation |
| `uk notes` | Ukrainian saved messages for one person |

The text-only pool includes media scripts. Discuss the subject in a way that also makes sense without a visible attachment. Check the photograph number against the matching folder in `../Scenes`. Write notes as independent reminders. Their first ten lines correspond to photos 1–8, the document and the video, in that order. Additional notes can follow in any order.

The two main voices alternate. Prefix a line with `+ ` to give it to another group member. The same turn goes to the corresponding main voice in a private chat. A digit before the first space quotes an earlier line, counting from one. For example, `+1 ` is another member replying to the first line. Choose a speaker of the opposite parity so the quote also works in a two-person chat. Without a number the preceding message is the suggested reply target.

Use `{first~second}` for alternative wording, `@when` and other names in `Vocabulary.php` for details that stay consistent within one exchange, and `\n` for a line break. Separate a private version from a group line with ` || `. An optional extra sentence after ` | ` must make sense with either version. Keep words that depend on each other grammatically in the same alternative.

## Verification

Run `php database/seeders/Demo/Stories/check.php` from the repository root. It checks every source block, exercises all languages and media modes, tests direct lookup after a skip, rejects invalid controls and measures repetition across 315 Russian group episodes per topic. Short everyday phrases can recur. Read full exchanges after editing, especially the private turns and any replies that skip an intervening comment.
