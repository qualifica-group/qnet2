<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why an AI assistant turn ended without an answer (spec 0433, `fixed_texts`).
 * Each code has one fixed English phrase, translated in lang/it.json.
 */
enum AiTurnErrorCode: string
{
    case ModelUnavailable = 'model_unavailable';
    case KeyRejected = 'key_rejected';
    case ModelBadRequest = 'model_bad_request';
    case ModelPriceMissing = 'model_price_missing';
    case ConnectorUnavailable = 'connector_unavailable';
    case LinkLost = 'link_lost';
    case TooManySteps = 'too_many_steps';
    case TurnTimeout = 'turn_timeout';
    case StreamError = 'stream_error';
    case SwitchedOff = 'switched_off';
    case LimitPerson = 'limit_person';
    case LimitFunction = 'limit_function';
    case LimitTotal = 'limit_total';
    case LimitBlocked = 'limit_blocked';
    case Internal = 'internal';

    public function message(string $locale): string
    {
        $text = match ($this) {
            self::ModelUnavailable => 'The assistant could not reach the model. Try again later.',
            self::KeyRejected => 'The assistant could not use the model service: the key was rejected. Ask an administrator to check it.',
            self::ModelBadRequest => 'The assistant stopped: the model refused this request.',
            self::ModelPriceMissing => 'The assistant stopped: the price of the model is not set. Ask an administrator to set it.',
            self::ConnectorUnavailable => 'The assistant could not reach its tools. Try again later.',
            self::LinkLost => 'Your session changed. Send your message again.',
            self::TooManySteps => 'The assistant stopped: this request needed too many steps.',
            self::TurnTimeout => 'The assistant stopped: this request took too long.',
            self::StreamError => 'The model returned an error. Try again.',
            self::SwitchedOff => 'The AI assistant has been switched off.',
            self::LimitPerson => 'You have reached your assistant spending limit.',
            self::LimitFunction => 'Your function has reached the assistant spending limit.',
            self::LimitTotal => 'The company has reached the assistant spending limit.',
            self::LimitBlocked => 'The assistant is not available to you. Ask whoever administers QNET2.',
            self::Internal => 'Something went wrong. Try again later.',
        };

        return __($text, [], $locale);
    }

    /** A spending limit stopped the turn: it closes `limit_reached` and the closer saves the data of the limit. */
    public function isLimit(): bool
    {
        return in_array($this, [self::LimitPerson, self::LimitFunction, self::LimitTotal, self::LimitBlocked], true);
    }
}
