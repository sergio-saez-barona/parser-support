<?php
/**
 * This file is part of ssaezba/parser-support.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2022-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\ParserSupport;

use Ssaezba\AppSupport\Support\Facades\Log;
use Psr\Log\LogLevel;

trait ModelCheckTrait
{
    /** @var string[] $ruleStack */
    private array $ruleStack = [];

    protected function initRuleStack(): void
    {
        $this->ruleStack = [];
    }

    /**
     * This method is invoked at the beginning of each parsing rule,
     *   just after creating the corresponding object, if any.
     *
     * @note Rule identifier is defined in Rules
     * @param string $rule
     * @param object|null $object
     * @param string $typeName
     * @param bool $isNew
     * @return void
     */
    protected function beginRule(string $rule, ?object $object, string $typeName, bool $isNew): void
    {
        Log::debug("BEGIN $rule");
        Log::incTab(LogLevel::DEBUG);

        // Push the current rule
        $this->ruleStack[] = $rule;

        if ($isNew && $object instanceof ParserNode) {
            $this->setLocation($object);
        }

        $method = "beginRule{$rule}";
        if (method_exists($this, $method)) {
            $this->$method($object);
        }
    }

    /**
     * This method is invoked at the end of each parsing rule,
     *   just before returning to calling rule method.
     *
     * @note Rule identifier is defined in Rules
     * @param string $rule
     * @param object|null $object
     * @param string $typeName
     * @param bool $isNew
     * @return void
     */
    protected function endRule(string $rule, ?object $object, string $typeName, bool $isNew): void
    {
        if ($isNew && !is_null($object)) {
            $this->nodeCheck($object, $typeName);
        }

        $method = "endRule{$rule}";
        if (method_exists($this, $method)) {
            $this->$method($object);
        }

        // Pop the current rule
        array_pop($this->ruleStack);

        Log::decTab(LogLevel::DEBUG);
        Log::debug("END $rule");
    }

    //***********************************************
    // Internal methods
    //***********************************************

    /**
     * It returns current rule identifier
     * @return string|null
     * @see Rules
     */
    protected function currentRule(): ?string
    {
        if (empty($this->ruleStack)) return null;

        return end($this->ruleStack);
    }

    /**
     * It returns parent rule identifier
     * @return string|null
     * @see Rules
     */
    protected function parentRule(): ?string
    {
        if (count($this->ruleStack) <= 1) return null;

        end($this->ruleStack);

        return prev($this->ruleStack);
    }

    /**
     * It executes the check method for a given class, if any
     *   The method pattern will be:
     *   $typeName = "ClassType"
     *   class ClassType -> function checkClassType (ClassType $node)
     */
    protected function nodeCheck(object $node, string $typeName): void
    {
        $method = "check{$typeName}";
        if (method_exists($this, $method)) {
            $this->$method($node);
        }
    }

    abstract protected function setLocation(ParserNode $obj);
}