# Recorded messages

These are two original synthetic voice notes from the same fictional adult in the developer and AI groups. The [manifest](manifest.json) includes the scripts, duration and checksums. The speech was generated with OpenAI Sound, reviewed, trimmed and encoded as 44.1 kHz mono MP3. The application uses the two local files directly. No generation service or microphone is involved during seeding.

The developer group also has a five-second screen recording of the [request and response animation](../Scenes/README.md#silent-animations). It uses the panel's video message player. Ordinary video attachments remain distinct. The recordings require an enabled recording option on the host panel, English in the language mix and the speakers in the conversation. Disabling media suppresses both.

For independent verification, run from the project root on a machine with FFmpeg.

```sh
for clip in database/seeders/Demo/Recordings/*.mp3; do
    ffprobe -v error -show_entries stream=codec_name,duration,sample_rate,channels "$clip"
    ffmpeg -v error -xerror -i "$clip" -f null -
done
```
