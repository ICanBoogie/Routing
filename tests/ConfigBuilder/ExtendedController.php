<?php

namespace Test\ICanBoogie\Routing\ConfigBuilder;

use ICanBoogie\HTTP\Response;
use ICanBoogie\Routing\Attribute\Extensions;
use ICanBoogie\Routing\Attribute\Get;
use ICanBoogie\Routing\Attribute\Post;

#[Extensions(Access::MEMBERS)]
final class ExtendedController
{
    #[Get('/extended')]
    #[Get('/extended/page/:page')]
    #[Extensions(Access::EVERYONE)]
    public function list(int $page = 1): Response
    {
        return new Response();
    }

    #[Post('/extended')]
    public function create(): Response
    {
        return new Response();
    }
}
