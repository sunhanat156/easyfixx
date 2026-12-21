plugins {
    id("com.android.application")
    id("kotlin-android")
    // ปรับลำดับ: ให้ Flutter Plugin มาก่อน Google Services
    id("dev.flutter.flutter-gradle-plugin")
    id("com.google.gms.google-services")
}

android {
    namespace = "com.okaychang.app.okaychang"
    compileSdk = 34

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = "17"
    }

    defaultConfig {
        applicationId = "com.okaychang.app.okaychang"
        minSdk = flutter.minSdkVersion // บังคับเป็น 23 เพื่อรองรับ Firebase BoM 33.9.0
        targetSdk = 34
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    buildTypes {
        release {
            signingConfig = signingConfigs.getByName("debug")
            isMinifyEnabled = false
            isShrinkResources = false
        }
    }
}

flutter {
    source = "../.."
}

dependencies {
    // ใช้ Firebase BoM เพื่อจัดการเวอร์ชัน Library ให้สอดคล้องกัน
    implementation(platform("com.google.firebase:firebase-bom:33.9.0"))
    implementation("com.google.firebase:firebase-firestore")
    implementation("com.google.firebase:firebase-analytics")
}
