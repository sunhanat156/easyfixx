pluginManagement {
    val flutterSdkPath =
        run {
            val properties = java.util.Properties()
            file("local.properties").inputStream().use { properties.load(it) }
            val flutterSdkPath = properties.getProperty("flutter.sdk")
            require(flutterSdkPath != null) { "flutter.sdk not set in local.properties" }
            flutterSdkPath
        }

    includeBuild("$flutterSdkPath/packages/flutter_tools/gradle")

    repositories {
        google()
        mavenCentral()
        gradlePluginPortal()
    }
}

plugins {
    // อัปเกรดเป็น 8.6.0 เพื่อให้รองรับ Java 17+ และลด Warning
    id("com.android.application") version "8.6.0" apply false
    id("com.android.library") version "8.6.0" apply false
    
    // อัปเกรดเป็น 2.1.0 เพื่อแก้ปัญหา 'compiled with an incompatible version of Kotlin'
    id("org.jetbrains.kotlin.android") version "2.1.0" apply false
    
    // Google Services สำหรับ Firebase
    id("com.google.gms.google-services") version "4.4.2" apply false
}

include(":app")