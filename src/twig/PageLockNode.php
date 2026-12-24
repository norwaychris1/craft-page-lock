<?php

namespace urgesta\pagelock\twig;

use Twig\Compiler;
use Twig\Node\Node;

class PageLockNode extends Node
{
    public function compile(Compiler $compiler): void
    {
        $compiler
            ->addDebugInfo($this)
            ->write('\urgesta\pagelock\Plugin::getInstance()->gate->enforceTag(');

        if ($this->hasNode('name')) {
            $compiler->subcompile($this->getNode('name'));
        } else {
            $compiler->raw('null');
        }

        $compiler->raw(");\n");
    }
}
