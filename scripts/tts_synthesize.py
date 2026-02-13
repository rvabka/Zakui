#!/usr/bin/env python3
"""
Edge TTS Podcast Synthesizer
Generates podcast audio from a dialogue script using Microsoft Edge TTS (free)
"""

import asyncio
import json
import sys
import os
import tempfile
from pathlib import Path

try:
    import edge_tts
except ImportError:
    print(json.dumps({"error": "edge_tts not installed. Run: pip install edge-tts"}))
    sys.exit(1)

try:
    from pydub import AudioSegment
except ImportError:
    print(json.dumps({"error": "pydub not installed. Run: pip install pydub"}))
    sys.exit(1)

# Polish voices (high quality neural voices)
# Host A = Anna (female expert), Host B = Bartek (male curious listener)
VOICES = {
    "A": "pl-PL-ZofiaNeural",  # Female voice for Anna
    "B": "pl-PL-MarekNeural",  # Male voice for Bartek
    "Host A": "pl-PL-ZofiaNeural",  # Alternative naming
    "Host B": "pl-PL-MarekNeural",  # Alternative naming
}

# Voice settings per emotion
EMOTION_SETTINGS = {
    "neutral": {"rate": "+0%", "pitch": "+0Hz"},
    "excited": {"rate": "+10%", "pitch": "+50Hz"},
    "curious": {"rate": "+5%", "pitch": "+25Hz"},
    "thoughtful": {"rate": "-5%", "pitch": "-10Hz"},
}

# Limit concurrent TTS requests to avoid rate limiting
MAX_CONCURRENT_REQUESTS = 5


async def synthesize_segment(
    text: str, voice: str, emotion: str, output_path: str, max_retries: int = 3
) -> bool:
    """Synthesize a single text segment to audio file with retry logic"""
    settings = EMOTION_SETTINGS.get(emotion, EMOTION_SETTINGS["neutral"])

    for attempt in range(max_retries):
        try:
            communicate = edge_tts.Communicate(
                text=text, voice=voice, rate=settings["rate"], pitch=settings["pitch"]
            )
            await communicate.save(output_path)
            return True
        except Exception as e:
            if attempt < max_retries - 1:
                # Exponential backoff: 1s, 2s, 4s
                wait_time = 2**attempt
                print(
                    f"Retry {attempt + 1}/{max_retries} for segment after {wait_time}s: {e}",
                    file=sys.stderr,
                )
                await asyncio.sleep(wait_time)
            else:
                raise e
    return False


async def synthesize_segment_with_index(
    semaphore: asyncio.Semaphore,
    index: int,
    text: str,
    voice: str,
    emotion: str,
    output_path: str,
) -> tuple[int, str, bool]:
    """Synthesize a segment with semaphore for rate limiting and return its index for ordering"""
    async with semaphore:
        try:
            await synthesize_segment(text, voice, emotion, output_path)
            return (index, output_path, True)
        except Exception as e:
            print(f"Error synthesizing segment {index}: {e}", file=sys.stderr)
            return (index, output_path, False)


async def synthesize_podcast(script: list, output_path: str) -> dict:
    """
    Synthesize full podcast from dialogue script using controlled parallel processing.

    Args:
        script: List of dialogue segments with speaker, text, emotion
        output_path: Path to save the final MP3 file

    Returns:
        Dict with success status, duration, metadata and timestamps
    """
    temp_dir = tempfile.mkdtemp(prefix="podcast_")

    # Semaphore to limit concurrent requests and avoid rate limiting
    semaphore = asyncio.Semaphore(MAX_CONCURRENT_REQUESTS)

    try:
        # Prepare all synthesis tasks
        tasks = []
        segment_info = []  # Store (original_index, segment_path, segment_data)

        for i, segment in enumerate(script):
            text = segment.get("text", "")
            if not text.strip():
                continue

            speaker = segment.get("speaker", "A")
            emotion = segment.get("emotion", "neutral")
            voice = VOICES.get(speaker, VOICES["A"])
            segment_path = os.path.join(temp_dir, f"segment_{i:04d}.mp3")

            # Create async task with semaphore for controlled parallelism
            task = synthesize_segment_with_index(
                semaphore, i, text, voice, emotion, segment_path
            )
            tasks.append(task)
            segment_info.append((i, segment_path, segment))

        if not tasks:
            return {"success": False, "error": "No valid segments to synthesize"}

        # Run segments with controlled concurrency (max N at a time) to avoid rate limits
        print(
            f"🚀 Starting synthesis of {len(tasks)} segments (max {MAX_CONCURRENT_REQUESTS} concurrent)...",
            file=sys.stderr,
        )
        results = await asyncio.gather(*tasks)
        print(f"✅ All {len(tasks)} segments processed", file=sys.stderr)

        # Check for failures
        failed = [r for r in results if not r[2]]
        if failed:
            return {
                "success": False,
                "error": f"Failed to synthesize {len(failed)} segments",
            }

        # Sort results by original index to maintain order
        results_sorted = sorted(results, key=lambda x: x[0])

        # Load all audio segments ONCE and calculate durations
        segment_audios = []
        segment_durations = []

        for idx, (orig_idx, seg_path, success) in enumerate(results_sorted):
            audio = AudioSegment.from_mp3(seg_path)
            segment_audios.append(audio)
            segment_durations.append(len(audio) / 1000)  # Convert to seconds

        # Combine all segments with short pauses
        combined = AudioSegment.empty()
        pause = AudioSegment.silent(duration=300)  # 300ms pause between speakers
        pause_duration = 0.3

        for i, audio in enumerate(segment_audios):
            combined += audio
            if i < len(segment_audios) - 1:
                combined += pause

        # Build script with timestamps
        script_with_timestamps = []
        current_time = 0.0

        for idx, (orig_idx, seg_path, segment) in enumerate(
            [(r[0], r[1], segment_info[i][2]) for i, r in enumerate(results_sorted)]
        ):
            segment_data = segment_info[idx][2]
            duration = segment_durations[idx]

            script_with_timestamps.append(
                {
                    "index": orig_idx,
                    "speaker": segment_data.get("speaker", "A"),
                    "text": segment_data.get("text", ""),
                    "emotion": segment_data.get("emotion", "neutral"),
                    "start_time": round(current_time, 2),
                    "end_time": round(current_time + duration, 2),
                }
            )

            current_time += duration + pause_duration

        # Export final audio
        combined.export(output_path, format="mp3", bitrate="192k")
        duration_seconds = len(combined) / 1000

        return {
            "success": True,
            "duration_seconds": int(duration_seconds),
            "file_path": output_path,
            "segments_count": len(segment_audios),
            "voices": VOICES,
            "script_with_timestamps": script_with_timestamps,
        }

    except Exception as e:
        return {"success": False, "error": str(e)}
    finally:
        # Cleanup temp files using shutil for reliable removal
        try:
            import shutil

            shutil.rmtree(temp_dir, ignore_errors=True)
        except:
            pass


def main():
    """Main entry point - reads script from stdin or file argument"""

    # Read input
    if len(sys.argv) > 2:
        # Arguments: script_file output_path
        script_file = sys.argv[1]
        output_path = sys.argv[2]

        with open(script_file, "r", encoding="utf-8") as f:
            script = json.load(f)
    else:
        # Read from stdin
        input_data = json.loads(sys.stdin.read())
        script = input_data.get("script", [])
        output_path = input_data.get("output_path", "/tmp/podcast.mp3")

    if not script:
        print(json.dumps({"error": "No script provided"}))
        sys.exit(1)

    # Ensure output directory exists
    Path(output_path).parent.mkdir(parents=True, exist_ok=True)

    # Run synthesis
    result = asyncio.run(synthesize_podcast(script, output_path))

    # Output result as JSON
    print(json.dumps(result))

    sys.exit(0 if result.get("success") else 1)


if __name__ == "__main__":
    main()
