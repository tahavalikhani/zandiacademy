"""What does Whisper hear? python3 hear.py <model folder> <fa|fr> file… (a check of the spoken words, not of the times)"""
import sys, subprocess, numpy as np
from faster_whisper import WhisperModel
m = WhisperModel(sys.argv[1], device="cpu", compute_type="int8")
for f in sys.argv[3:]:
    a = np.frombuffer(subprocess.run(["ffmpeg","-v","error","-i",f,"-ac","1","-ar","16000","-f","s16le","-"],capture_output=True).stdout, np.int16).astype(np.float32)/32768
    s, _ = m.transcribe(a, language=sys.argv[2], beam_size=5, word_timestamps=True, vad_filter=False)
    print("==", f, round(len(a)/16000,2)); 
    for x in s: print(f"{x.start:6.2f}-{x.end:6.2f} {x.text}   [{min(w.probability for w in x.words):.2f}]")
