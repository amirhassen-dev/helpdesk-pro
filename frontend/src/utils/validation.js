/**
 * Enterprise input sanitization & validation helpers aligned with Laravel Form Requests.
 */

export function stripHtmlTags(value) {
  return String(value ?? '').replace(/<[^>]*>/g, '')
}

export function sanitizeSingleLine(value) {
  return stripHtmlTags(value).replace(/\s+/g, ' ').trim()
}

export function sanitizeMultiLine(value) {
  return stripHtmlTags(value).trim()
}

export function sanitizeEmail(value) {
  return String(value ?? '').trim().toLowerCase()
}

export function normalizePhoneNumber(value) {
  if (value === null || value === undefined) return ''
  const cleaned = String(value).trim().replace(/[\s\-().]+/g, '')
  if (!cleaned) return ''

  const ethiopianLocal = cleaned.match(/^0([79]\d{8}|11\d{7}|[2-5]\d{8})$/)
  if (ethiopianLocal) {
    return `+251${ethiopianLocal[1]}`
  }

  return cleaned
}

export function validatePersonName(value, label = 'Full name') {
  const cleaned = sanitizeSingleLine(value)
  if (!cleaned) return `${label} is required.`
  if (cleaned.length < 2) return `${label} must be at least 2 characters.`
  if (cleaned.length > 100) return `${label} must not exceed 100 characters.`
  if (!/\p{L}/u.test(cleaned) || !/^[\p{L}\s\-']+$/u.test(cleaned)) {
    return `${label} may only contain letters, spaces, hyphens, and apostrophes.`
  }
  return null
}

export function validateEmail(value, { required = true, label = 'Email' } = {}) {
  const cleaned = sanitizeEmail(value)
  if (!cleaned) {
    return required ? `${label} is required.` : null
  }
  if (cleaned.length > 190) return `${label} must not exceed 190 characters.`
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(cleaned)) {
    return `Please enter a valid ${label.toLowerCase()} address.`
  }
  return null
}

export function validatePhoneNumber(value, { required = true, label = 'Phone number' } = {}) {
  const normalized = normalizePhoneNumber(value)
  if (!normalized) {
    return required ? `${label} is required.` : null
  }

  const isEthiopian = /^\+251(?:[79]\d{8}|11\d{7}|[2-5]\d{8})$/.test(normalized)
  const isInternational = /^\+(?!251)[1-9]\d{9,14}$/.test(normalized)

  if (!isEthiopian && !isInternational) {
    return 'Please enter a valid Ethiopian (+2519/7..., 09/07...) or international phone number.'
  }

  return null
}

export function getPasswordChecklist(value) {
  const raw = String(value ?? '')
  return {
    minLength: raw.length >= 8 && raw.length <= 64,
    upper: /[A-Z]/.test(raw),
    lower: /[a-z]/.test(raw),
    number: /\d/.test(raw),
    symbol: /[^A-Za-z0-9]/.test(raw),
  }
}

export function validateStrongPassword(
  value,
  { required = true, confirmation = undefined, checkConfirmation = false } = {}
) {
  const raw = String(value ?? '')
  if (!raw) {
    return required ? 'Password is required.' : null
  }
  if (raw.length < 8) return 'Password must be at least 8 characters long.'
  if (raw.length > 64) return 'Password must not exceed 64 characters.'

  const checks = getPasswordChecklist(raw)
  if (!checks.upper || !checks.lower || !checks.number || !checks.symbol) {
    return 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.'
  }

  if (checkConfirmation && raw !== String(confirmation ?? '')) {
    return 'Password confirmation does not match.'
  }

  return null
}

export function validateTextLength(
  value,
  { required = true, min = 0, max = 5000, multiline = false, label = 'Field' } = {}
) {
  const cleaned = multiline ? sanitizeMultiLine(value) : sanitizeSingleLine(value)
  if (!cleaned) {
    return required ? `${label} is required.` : null
  }
  if (min > 0 && cleaned.length < min) {
    return `${label} must be at least ${min} characters.`
  }
  if (cleaned.length > max) {
    return `${label} must not exceed ${max} characters.`
  }
  return null
}

export function validateTransactionReference(value, paymentMethod) {
  const cleaned = sanitizeSingleLine(value)
  if (paymentMethod !== 'cash' && !cleaned) {
    return 'Transaction reference is required for this payment method.'
  }
  if (!cleaned) return null
  if (cleaned.length < 4) return 'Transaction reference must be at least 4 characters.'
  if (cleaned.length > 100) return 'Transaction reference must not exceed 100 characters.'
  if (!/^[A-Za-z0-9\-_/]+$/.test(cleaned)) {
    return 'Transaction reference may only contain letters, numbers, hyphens, underscores, and slashes.'
  }
  return null
}

export function validateUploadFile(
  file,
  {
    required = false,
    allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'txt'],
    maxBytes = 5 * 1024 * 1024,
    label = 'File',
  } = {}
) {
  if (!file) {
    return required ? `${label} is required.` : null
  }

  const ext = String(file.name || '').split('.').pop()?.toLowerCase() || ''
  if (!allowedExtensions.includes(ext)) {
    return `Only ${allowedExtensions.map((e) => e.toUpperCase()).join(', ')} files are allowed.`
  }

  if (file.size > maxBytes) {
    return `${label} size must not exceed ${Math.round(maxBytes / (1024 * 1024))}MB.`
  }

  return null
}

/**
 * Evaluates a map of field => errorMessageOrNull and returns Laravel-compatible fieldErrors.
 */
export function collectFieldErrors(rulesMap) {
  const errors = {}
  for (const [field, message] of Object.entries(rulesMap)) {
    if (message) {
      errors[field] = [message]
    }
  }
  const firstError = Object.values(errors).flat()[0] || ''
  return {
    valid: Object.keys(errors).length === 0,
    errors,
    firstError,
  }
}
