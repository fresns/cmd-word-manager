<?php

/*
 * Fresns (https://fresns.org)
 * Copyright (C) 2021-Present Jevan Tang
 * Released under the Apache-2.0 License.
 */

namespace Fresns\CmdWordManager;

use Fresns\CmdWordManager\DTO\CmdWordResponseDTO;
use Fresns\CmdWordManager\Exceptions\Constants\ExceptionConstant;
use Fresns\DTO\Exceptions\ResponseException;

class CmdWord
{
    const FORWARD_CALL_TYPE_NEW = 'new';
    const FORWARD_CALL_TYPE_STATIC = 'static';

    protected $handleProvider;

    public function __construct(protected string $name, protected array $provider, protected string $fskey)
    {
    }

    /**
     * @param  array  $cmdWord  ['word' => XxxClass::CMD_XXX_YYY, 'provider' => [ZzzClass::class, 'handleCmdXxYyy]];
     * @return static
     */
    public static function make(array $cmdWord, string $fskey): static
    {
        return new static($cmdWord['word'], $cmdWord['provider'], $fskey);
    }

    /**
     * The fskey of the plugin that provides the command word.
     *
     * @return string
     */
    public function getFskey(): string
    {
        return $this->fskey;
    }

    /**
     * XxxService::CMD_XXX_CMD.
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * [XxxService::class, 'xxxCmd'].
     *
     * @return array
     */
    public function getProvider(): array
    {
        return $this->provider;
    }

    /**
     * The handler is only resolved when the command word is called, not when it is registered.
     * At registration time, the services the handler depends on may not be available yet.
     */
    public function getHandleProvider()
    {
        if ($this->handleProvider) {
            return $this->handleProvider;
        }

        $className = $this->getHandleClassName();

        $handler = $this->getForwardCallType() === self::FORWARD_CALL_TYPE_STATIC ? $className : app($className);

        return $this->handleProvider = [$handler, $this->getHandleMethod()];
    }

    /**
     * @return string
     */
    public function getHandleClassName(): string
    {
        [$className, $methodName] = $this->getProvider();

        return $className;
    }

    /**
     * @return string
     */
    public function getHandleMethod(): string
    {
        [$className, $methodName] = $this->getProvider();

        return Str::camel($methodName);
    }

    public function getHandleClass(): object|string
    {
        [$class, $methodName] = $this->getHandleProvider();

        return $class;
    }

    public function getForwardCallType(): string
    {
        return is_callable([$this->getHandleClassName(), $this->getHandleMethod()])
            ? self::FORWARD_CALL_TYPE_STATIC
            : self::FORWARD_CALL_TYPE_NEW;
    }

    public function isCallable(): bool
    {
        return class_exists($this->getHandleClassName()) && is_callable($this->getHandleProvider());
    }

    public function handle($args = null)
    {
        $args = (array) ($args ?? []);

        try {
            $response = call_user_func_array($this->getHandleProvider(), $args);
        } catch (ResponseException $e) {
            return $this->makeErrorResponse(ExceptionConstant::CMD_WORD_PARAM_ERROR, $e);
        }

        // Command word no response result
        if (is_null($response)) {
            ExceptionConstant::getHandleClassByCode(ExceptionConstant::CMD_WORD_RESP_ERROR)::throw("The cmd word {$this->getName()} did not return a result.");
        }

        if (! is_array($response)) {
            return $response;
        }

        // Verify that the response information meets the specification
        try {
            $responseDTO = CmdWordResponseDTO::make($response);
        } catch (ResponseException $e) {
            return $this->makeErrorResponse(ExceptionConstant::CMD_WORD_RESULT_ERROR, $e);
        }

        return CmdWordResponse::make([
            'code' => $responseDTO->getItem('code'),
            'message' => $responseDTO->getItem('message'),
            'data' => $responseDTO->getItem('data', []),
        ]);
    }

    public function getErrorMessage($message, $exception = null)
    {
        return sprintf('[%s][%s]: %s, reason: %s', $this->getFskey(), $this->getName(), $message, $exception?->getMessage());
    }

    protected function makeErrorResponse(int $code, \Throwable $exception): CmdWordResponse
    {
        return CmdWordResponse::make([
            'code' => $code,
            'message' => $this->getErrorMessage(ExceptionConstant::getErrorDescriptionByCode($code), $exception),
            'data' => [
                $exception->getMessage(),
            ],
        ]);
    }
}
