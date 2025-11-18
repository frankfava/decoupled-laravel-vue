package com.example.auth.exception

class InvalidCredentialsException(message: String = "The provided credentials are incorrect.") : RuntimeException(message)

class DuplicateEmailException(message: String = "The email has already been taken.") : RuntimeException(message)

class TokenDecryptionException(message: String = "Failed to decrypt token.") : RuntimeException(message)

class PasswordMismatchException(message: String = "The password field confirmation does not match.") : RuntimeException(message)
