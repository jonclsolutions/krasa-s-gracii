<?php

/**
 * @file TranslateApiMessages.php
 * @path api/app/Http/Middleware/TranslateApiMessages.php
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Messages of the API in the language of the installation: `message` and the texts of
 *   `errors` are looked up in lang/<locale>.json (the English text is the key) - in every error answer
 *   and in a successful one that is a message only. The code keeps its English messages, one file per
 *   language holds their translations; a text without a translation stays as it is. The rules of the
 *   validator have their own file, lang/<locale>/validation.php.
 * @usage Global middleware (bootstrap/app.php) - it sees the answers of the exceptions too (404, 429).
 * @dependencies config app.locale, the JSON loader of the translator
 * @note Only a lookup in the JSON file, never `__()`: a message may contain the input of the caller
 *   and `__()` would also look for a translation file named after the text.
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Translation\Translator;
use stdClass;
use Symfony\Component\HttpFoundation\Response;

class TranslateApiMessages
{
    /** @param Translator $translator Translator of the application (its loader reads the JSON files). */
    public function __construct(private readonly Translator $translator) {}

    /**
     * @description Translates the texts of an error or of a message; an answer with data passes
     *   unchanged (and is not decoded).
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (!$response instanceof JsonResponse
            || ($response->getStatusCode() < 400 && !str_starts_with((string) $response->getContent(), '{"message":'))) {
            return $response;
        }

        $texts = $this->translator->getLoader()->load($this->translator->getLocale(), '*', '*');
        $data = $response->getData(); // objects stay objects - an empty one is not sent as a list
        if ($texts === [] || !$data instanceof stdClass) {
            return $response;
        }
        $first = Arr::first(Arr::flatten(json_decode((string) json_encode($data->errors ?? []), true)));
        if (is_string($first) && isset($texts[$first]) && str_starts_with((string) ($data->message ?? ''), $first)) {
            // the summary of the validator: the first error "(and 2 more errors)"
            $data->message = $texts[$first] . substr($data->message, strlen($first));
        }
        foreach (['message', 'errors'] as $key) {
            if (isset($data->{$key})) {
                $data->{$key} = $this->translate($data->{$key}, $texts);
            }
        }

        return $response->setData($data);
    }

    /**
     * @description Translates a text, or every text of a (nested) list or object.
     * @param mixed $value Text, list / object of texts or another value (kept).
     * @param array<string, string> $texts Translations by the English text.
     * @return mixed
     */
    private function translate(mixed $value, array $texts): mixed
    {
        if (is_array($value) || $value instanceof stdClass) {
            $items = array_map(fn (mixed $item): mixed => $this->translate($item, $texts), (array) $value);

            return is_array($value) ? $items : (object) $items;
        }

        return is_string($value) ? ($texts[$value] ?? $value) : $value;
    }
}
