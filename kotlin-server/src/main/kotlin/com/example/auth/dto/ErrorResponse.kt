package com.example.auth.dto

data class ErrorResponse(
    val message: String,
    val errors: Map<String, List<String>>? = null
)
