FROM ghcr.io/cirruslabs/android-sdk:34

ENV GRADLE_VERSION=8.5
RUN curl -sSL "https://services.gradle.org/distributions/gradle-${GRADLE_VERSION}-bin.zip" -o /tmp/gradle.zip \
    && unzip -q /tmp/gradle.zip -d /opt \
    && rm /tmp/gradle.zip \
    && ln -s "/opt/gradle-${GRADLE_VERSION}/bin/gradle" /usr/local/bin/gradle

WORKDIR /project
COPY . /project

RUN if [ ! -f /project/release-keystore.jks ]; then \
      keytool -genkeypair -v \
        -keystore /project/release-keystore.jks \
        -alias finanzas_release \
        -keyalg RSA \
        -keysize 2048 \
        -validity 10000 \
        -storepass "FinanzasRelease2026!" \
        -keypass "FinanzasRelease2026!" \
        -dname "CN=Finanzas Personales, OU=Mobile, O=Finanzas Personales, L=Bogota, ST=Cundinamarca, C=CO"; \
    fi

RUN gradle assembleRelease --no-daemon --stacktrace
