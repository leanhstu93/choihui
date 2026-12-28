<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thao tác vi phạm quy tắc của Góc của con. Thông báo bằng tiếng Việt để giao diện hiện thẳng
 * cho người dùng.
 */
final class KidsActionException extends RuntimeException {}
