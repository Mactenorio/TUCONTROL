import json
import subprocess
import sys
from http.server import BaseHTTPRequestHandler, HTTPServer

from vosk import KaldiRecognizer, Model, SetLogLevel

SetLogLevel(-1)
model = Model("/opt/voice/vosk-model-small-es-0.42")


def recognize(payload):
    audio = subprocess.run(
        ["ffmpeg", "-v", "error", "-protocol_whitelist", "pipe", "-format_whitelist",
         "matroska,webm,mov,m4a,mp4,ogg", "-i", "pipe:0", "-t", "21", "-vn",
         "-ac", "1", "-ar", "16000", "-f", "s16le", "pipe:1"],
        input=payload, stdout=subprocess.PIPE, timeout=12, check=True,
    ).stdout
    recognizer = KaldiRecognizer(model, 16000)
    recognizer.SetWords(True)
    words = []
    for start in range(0, len(audio), 8000):
        if recognizer.AcceptWaveform(audio[start:start + 8000]):
            words.extend(json.loads(recognizer.Result()).get("result", []))
    words.extend(json.loads(recognizer.FinalResult()).get("result", []))
    return {"transcript": " ".join(item["word"] for item in words),
            "review": not words or any(item["conf"] < 0.65 for item in words)}


class Preview(BaseHTTPRequestHandler):
    def do_POST(self):
        size = int(self.headers.get("Content-Length", 0))
        if self.path != "/preview" or not 0 < size <= 4194304:
            self.send_error(400)
            return
        try:
            result = recognize(self.rfile.read(size))
        except subprocess.SubprocessError:
            self.send_error(422)
            return
        body = json.dumps(result).encode()
        self.send_response(200)
        self.send_header("Content-Type", "application/json")
        self.end_headers()
        self.wfile.write(body)


if __name__ == "__main__":
    if "--serve" in sys.argv:
        HTTPServer(("0.0.0.0", 8080), Preview).serve_forever()
    else:
        print(json.dumps(recognize(sys.stdin.buffer.read()), ensure_ascii=False))
