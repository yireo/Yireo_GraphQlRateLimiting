<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Exception;

use Magento\Framework\GraphQl\Exception\GraphQlInputException;

class RateLimitExceededException extends GraphQlInputException
{
}
