<?php

namespace App\Exceptions;

/**
 * Thrown when a driver can't operate because required configuration (API
 * credentials, app IDs, etc.) is missing - distinct from SocialPublishingException's
 * general "the request itself failed" case, so callers/logs can tell "this
 * needs an env var set" apart from "the platform rejected the request."
 */
class ConfigurationException extends SocialPublishingException
{
}
