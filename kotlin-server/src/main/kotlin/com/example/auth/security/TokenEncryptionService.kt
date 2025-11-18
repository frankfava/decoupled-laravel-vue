package com.example.auth.security

import org.springframework.beans.factory.annotation.Value
import org.springframework.stereotype.Service
import java.security.MessageDigest
import java.util.*
import javax.crypto.Cipher
import javax.crypto.spec.IvParameterSpec
import javax.crypto.spec.SecretKeySpec

@Service
class TokenEncryptionService(
    @Value("\${app.encryption.key}") private val encryptionKey: String
) {
    private val algorithm = "AES/CBC/PKCS5Padding"

    // Extract the actual key from Laravel's "base64:" prefix format
    private val key: ByteArray = if (encryptionKey.startsWith("base64:")) {
        Base64.getDecoder().decode(encryptionKey.substring(7))
    } else {
        // If not base64 encoded, use first 32 bytes
        encryptionKey.toByteArray().copyOf(32)
    }

    fun encrypt(token: String): String {
        try {
            val cipher = Cipher.getInstance(algorithm)
            val secretKey = SecretKeySpec(key, "AES")

            // Generate random IV
            val iv = ByteArray(16)
            java.security.SecureRandom().nextBytes(iv)
            val ivSpec = IvParameterSpec(iv)

            cipher.init(Cipher.ENCRYPT_MODE, secretKey, ivSpec)
            val encrypted = cipher.doFinal(token.toByteArray(Charsets.UTF_8))

            // Combine IV + encrypted data and encode as base64
            val combined = iv + encrypted
            return Base64.getEncoder().encodeToString(combined)
        } catch (e: Exception) {
            throw RuntimeException("Failed to encrypt token", e)
        }
    }

    fun decrypt(encryptedToken: String): String {
        try {
            val combined = Base64.getDecoder().decode(encryptedToken)

            // Extract IV and encrypted data
            val iv = combined.copyOfRange(0, 16)
            val encrypted = combined.copyOfRange(16, combined.size)

            val cipher = Cipher.getInstance(algorithm)
            val secretKey = SecretKeySpec(key, "AES")
            val ivSpec = IvParameterSpec(iv)

            cipher.init(Cipher.DECRYPT_MODE, secretKey, ivSpec)
            val decrypted = cipher.doFinal(encrypted)

            return String(decrypted, Charsets.UTF_8)
        } catch (e: Exception) {
            throw RuntimeException("Failed to decrypt token", e)
        }
    }

    fun hashToken(token: String): String {
        val digest = MessageDigest.getInstance("SHA-256")
        val hash = digest.digest(token.toByteArray())
        return hash.joinToString("") { "%02x".format(it) }
    }
}
