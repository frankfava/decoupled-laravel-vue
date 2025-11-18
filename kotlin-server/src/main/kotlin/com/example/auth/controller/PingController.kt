package com.example.auth.controller

import org.springframework.web.bind.annotation.GetMapping
import org.springframework.web.bind.annotation.RequestMapping
import org.springframework.web.bind.annotation.RestController

@RestController
@RequestMapping("/api/ping")
class PingController {

    @GetMapping("/guest")
    fun guestPing(): String = "pong"

    @GetMapping("/auth")
    fun authPing(): String = "pong"
}
