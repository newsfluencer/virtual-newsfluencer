FROM alpine/ollama:latest

# Model to bake into the image, e.g. --build-arg LLM_MODEL=gemma3:4b
ARG LLM_MODEL=gemma3:4b
ENV LLM_MODEL=${LLM_MODEL}

# Start Ollama temporarily, pull the model into the image, then stop it
RUN ollama serve & sleep 5 && ollama pull ${LLM_MODEL} && kill $!

EXPOSE 11434
