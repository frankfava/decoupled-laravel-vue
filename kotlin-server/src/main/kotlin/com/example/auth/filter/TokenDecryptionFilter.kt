package com.example.auth.filter

import com.example.auth.security.TokenEncryptionService
import jakarta.servlet.FilterChain
import jakarta.servlet.http.HttpServletRequest
import jakarta.servlet.http.HttpServletRequestWrapper
import jakarta.servlet.http.HttpServletResponse
import org.slf4j.LoggerFactory
import org.springframework.stereotype.Component
import org.springframework.web.filter.OncePerRequestFilter

@Component
class TokenDecryptionFilter(
    private val tokenEncryptionService: TokenEncryptionService
) : OncePerRequestFilter() {

    private val logger = LoggerFactory.getLogger(TokenDecryptionFilter::class.java)

    override fun doFilterInternal(
        request: HttpServletRequest,
        response: HttpServletResponse,
        filterChain: FilterChain
    ) {
        val authHeader = request.getHeader("Authorization")
        val isEncrypted = request.getHeader("TOKEN-ENCRYPTED")?.toBoolean() ?: false

        if (authHeader != null && isEncrypted && authHeader.startsWith("Bearer ")) {
            try {
                val encryptedToken = authHeader.substring(7)
                val decryptedToken = tokenEncryptionService.decrypt(encryptedToken)

                // Wrap request with decrypted token
                val wrappedRequest = object : HttpServletRequestWrapper(request) {
                    override fun getHeader(name: String): String? {
                        return if (name.equals("Authorization", ignoreCase = true)) {
                            "Bearer $decryptedToken"
                        } else {
                            super.getHeader(name)
                        }
                    }

                    override fun getHeaders(name: String): java.util.Enumeration<String> {
                        return if (name.equals("Authorization", ignoreCase = true)) {
                            java.util.Collections.enumeration(listOf("Bearer $decryptedToken"))
                        } else {
                            super.getHeaders(name)
                        }
                    }
                }

                logger.debug("Token decrypted successfully")
                filterChain.doFilter(wrappedRequest, response)
                return
            } catch (e: Exception) {
                logger.error("Failed to decrypt token", e)
                response.status = HttpServletResponse.SC_UNAUTHORIZED
                response.contentType = "application/json"
                response.writer.write("""{"message": "Invalid encrypted token"}""")
                return
            }
        }

        filterChain.doFilter(request, response)
    }
}
