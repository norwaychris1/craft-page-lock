<?php

namespace urgesta\pagelock\twig;

use Twig\Node\Node;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;

/**
 * {% pagelock %}          guards the page by the rules that match its entry, section or URL
 * {% pagelock 'team' %}   guards the page with the rule named "team"
 */
class PageLockTokenParser extends AbstractTokenParser
{
    public function parse(Token $token): Node
    {
        $stream = $this->parser->getStream();
        $nodes = [];

        if (!$stream->test(Token::BLOCK_END_TYPE)) {
            $nodes['name'] = $this->parser->getExpressionParser()->parseExpression();
        }

        $stream->expect(Token::BLOCK_END_TYPE);

        return new PageLockNode($nodes, [], $token->getLine());
    }

    public function getTag(): string
    {
        return 'pagelock';
    }
}
