<?php

namespace RonasIT\Chat\Http\Requests\Messages;

use RonasIT\Chat\Contracts\Requests\ReactMessageRequestContract;

class ReactMessageRequest extends BaseMessageRequest implements ReactMessageRequestContract
{
    // TODO: remove the first lookahead when PCRE2 below 10.44 is not supported, its \X joins adjacent emoji https://github.com/PCRE2Project/pcre2/issues/410
    protected const string SINGLE_EMOJI_PATTERN = '/^(?!.*[^\x{200D}]\p{Extended_Pictographic})(?!(?!\p{Extended_Pictographic})(?!\p{Regional_Indicator}{2})(?![0-9#*]\x{FE0F}?\x{20E3}))\X$/uD';

    public function rules(): array
    {
        return [
            'emoji' => 'required|string|max:32|regex:' . self::SINGLE_EMOJI_PATTERN,
        ];
    }

    public function validateResolved(): void
    {
        $this->init();

        $this->checkMessageExists();

        parent::validateResolved();
    }
}
