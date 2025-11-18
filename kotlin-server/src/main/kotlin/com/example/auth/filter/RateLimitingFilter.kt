package com.example.auth.filter

import com.example.auth.model.User
import io.github.bucket4j.Bandwidth
import io.github.bucket4j.Bucket
import io.github.bucket4j.Refill
import jakarta.servlet.FilterChain
import jakarta.servlet.http.HttpServletRequest
import jakarta.servlet.http.HttpServletResponse
import org.springframework.security.core.context.SecurityContextHolder
import org.springframework.stereotype.Component
import org.springframework.web.filter.OncePerRequestFilter
import java.time.Duration
import java.util.concurrent.ConcurrentHashMap

@Component
class RateLimitingFilter : OncePerRequestFilter() {

    private val apiCache = ConcurrentHashMap<String, Bucket>()
    private val authCache = ConcurrentHashMap<String, Bucket>()

    override fun doFilterInternal(
        request: HttpServletRequest,
        response: HttpServletResponse,
        filterChain: FilterChain
    ) {
        val key = getClientKey(request)
        val isAuthEndpoint = request.requestURI.matches(Regex(".*/api/(login|register)"))

        val bucket = if (isAuthEndpoint) {
            resolveAuthBucket(key)
        } else {
            resolveApiBucket(key)
        }

        val probe = bucket.tryConsumeAndReturnRemaining(1)

        if (probe.isConsumed) {
            response.addHeader("X-Rate-Limit-Remaining", probe.remainingTokens.toString())
            filterChain.doFilter(request, response)
        } else {
            response.status = 429
            response.contentType = "application/json"
            response.writer.write("""{"message": "Too many requests"}""")
        }
    }

    private fun resolveApiBucket(key: String): Bucket {
        return apiCache.computeIfAbsent(key) {
            Bucket.builder()
                .addLimit(
                    Bandwidth.classic(
                        100,
                        Refill.intervally(100, Duration.ofMinutes(1))
                    )
                )
                .build()
        }
    }

    private fun resolveAuthBucket(key: String): Bucket {
        return authCache.computeIfAbsent(key) {
            Bucket.builder()
                .addLimit(
                    Bandwidth.classic(
                        4,
                        Refill.intervally(4, Duration.ofMinutes(1))
                    )
                )
                .build()
        }
    }

    private fun getClientKey(request: HttpServletRequest): String {
        val principal = SecurityContextHolder.getContext().authentication?.principal
        return if (principal is User && principal.id != null) {
            "user-${principal.id}"
        } else {
            request.remoteAddr
        }
    }
}
