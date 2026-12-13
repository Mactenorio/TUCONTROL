from io import BytesIO
from threading import Lock
import wave

from flask import Flask, Response, abort, request
from piper import PiperVoice, SynthesisConfig

app = Flask(__name__)
app.config["MAX_CONTENT_LENGTH"] = 16_384
voice = PiperVoice.load("/srv/es_ES-sharvard-medium.onnx")
lock = Lock()


@app.post("/speak")
def speak():
    data = request.get_json()
    text = data.get("text", "")
    speaker = data.get("speaker")
    if not isinstance(text, str) or not 0 < len(text.strip()) <= 2400 or speaker not in (0, 1):
        abort(422)
    output = BytesIO()
    with lock, wave.open(output, "wb") as wav:
        voice.synthesize_wav(text, wav, syn_config=SynthesisConfig(speaker_id=speaker))
    return Response(output.getvalue(), mimetype="audio/wav")

