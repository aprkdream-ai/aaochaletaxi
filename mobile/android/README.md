# AaoChaleTaxi Android app

A Trusted Web Activity: it opens `https://aaochaletaxi.com/open` full screen in the phone's own browser engine, so every web
release reaches app users without a new APK. One app for owners, drivers and customers (role decides the home screen).

## Build
Needs JDK 17, Android SDK 36 and Gradle 8.14+.

    echo "sdk.dir=$HOME/Library/Android/sdk" > local.properties
    gradle assembleRelease      # app/build/outputs/apk/release/app-release.apk  → website
    gradle bundleRelease        # app/build/outputs/bundle/release/*.aab         → Play Store

Website release: raise `versionCode`/`versionName`, build, copy to `public/downloads/aaochaletaxi.apk`, commit, deploy.

## Signing key (never commit)
`~/aaochaletaxi-keys/` (or `$AAOCHALE_KEYS`) holds `aaochaletaxi.jks` and `signing.properties`. Keep a backup in two places:
without this key existing users cannot update the app.

## No address bar
The app is full screen only while `https://aaochaletaxi.com/.well-known/assetlinks.json` lists the signing certificate's SHA-256
(source: `public/.well-known/assetlinks.json`). With Play App Signing, add Google's certificate fingerprint to the same list.
