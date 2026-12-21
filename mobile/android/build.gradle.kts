// 1. เพิ่มส่วน plugins ไว้ด้านบนสุดของไฟล์
plugins {
    // เพิ่มบรรทัดนี้เพื่อให้โปรเจกต์รู้จัก Google Services
    id("com.google.gms.google-services") version "4.4.2" apply false
    
    // หากคุณมีปลั๊กอินอื่นๆ เช่น kotlin-android ให้ใส่ไว้ที่นี่ด้วย
    // id("org.jetbrains.kotlin.android") version "1.8.22" apply false
}

allprojects {
    repositories {
        google()
        mavenCentral()
    }
}

val newBuildDir: Directory =
    rootProject.layout.buildDirectory
        .dir("../../build")
        .get()
rootProject.layout.buildDirectory.value(newBuildDir)

subprojects {
    val newSubprojectBuildDir: Directory = newBuildDir.dir(project.name)
    project.layout.buildDirectory.value(newSubprojectBuildDir)
}

subprojects {
    project.evaluationDependsOn(":app")
}

tasks.register<Delete>("clean") {
    delete(rootProject.layout.buildDirectory)
}