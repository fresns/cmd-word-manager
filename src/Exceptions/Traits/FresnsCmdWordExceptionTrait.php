<?php

/*
 * Fresns (https://fresns.org)
 * Copyright (C) 2021-Present Jevan Tang
 * Released under the Apache-2.0 License.
 */

namespace Fresns\CmdWordManager\Exceptions\Traits;

use Fresns\CmdWordManager\Exceptions\Constants\ExceptionConstant;

trait FresnsCmdWordExceptionTrait
{
    public function getErrorCode()
    {
        // The code specified when throwing takes precedence
        if ($this->getCode() !== 0) {
            return $this->getCode();
        }

        // Otherwise it is determined by the exception class, code 0 means success and must never be returned
        foreach (ExceptionConstant::ERROR_CODE_CLASS_MAP as $code => $class) {
            if ($this instanceof $class) {
                return $code;
            }
        }

        return ExceptionConstant::WORD_UNKNOWN_ERROR;
    }

    public function getErrorDescription()
    {
        $code = $this->getErrorCode();

        return ExceptionConstant::ERROR_CODE_DESCRIPTION_MAP[$code] ?? $code;
    }
}
