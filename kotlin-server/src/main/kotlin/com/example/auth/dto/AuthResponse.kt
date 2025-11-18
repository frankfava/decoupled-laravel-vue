package com.example.auth.dto

data class AuthResponse(
    val user: UserDto,
    val token: String,
    val tokenIsEncrypted: Boolean,
    val message: String
)
