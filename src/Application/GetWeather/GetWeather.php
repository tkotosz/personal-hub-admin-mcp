<?php

declare(strict_types=1);

namespace App\Application\GetWeather;

use App\Application\GetWeather\Component\CheckPlace;
use App\Application\GetWeather\Component\ReadWeather;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

final readonly class GetWeather
{
    /** @return Pipeline<Input, Reply, Problem|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(Input::class, 'Get weather')
            ->pipe(CheckPlace::class)
            ->pipe(ReadWeather::class);
    }
}
