<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation\Http;

enum Access
{
    case Public;
    case SignedIn;
    case Admin;
    case SignedInEvenIfPasswordChangeIsPending;
    case SignedInBeforePrivacyNotice;
}
