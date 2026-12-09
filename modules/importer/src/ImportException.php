<?php
declare(strict_types=1);

namespace Bot_aicms\Modules\Importer;

use Bot_aicms\Bot_aicmsException;

/** A failure the owner should read as it is (Russian text): the site did not open, the file is not an export, and so on. */
final class ImportException extends Bot_aicmsException
{
}
