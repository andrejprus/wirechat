# Sourced by the build and verification scripts. Prefer the caller's SDK/JDK.
if [ -z "${JAVA_HOME:-}" ]; then
    for home in "$HOME/brew/opt/openjdk@21" /opt/homebrew/opt/openjdk@21 /usr/local/opt/openjdk@21; do
        if [ -x "$home/libexec/openjdk.jdk/Contents/Home/bin/java" ]; then
            export JAVA_HOME="$home/libexec/openjdk.jdk/Contents/Home"
            break
        fi
    done
fi
if [ -n "${JAVA_HOME:-}" ]; then
    export PATH="$JAVA_HOME/bin:$PATH"
fi
if [ -z "${ANDROID_HOME:-}" ]; then
    export ANDROID_HOME="${ANDROID_SDK_ROOT:-$HOME/Library/Android/sdk}"
    if [ ! -d "$ANDROID_HOME" ] && [ -d "$HOME/Android/Sdk" ]; then
        export ANDROID_HOME="$HOME/Android/Sdk"
    fi
fi
export PATH="$ANDROID_HOME/build-tools/36.0.0:$ANDROID_HOME/platform-tools:$ANDROID_HOME/cmdline-tools/latest/bin:$ANDROID_HOME/emulator:$PATH"
