<?php

namespace Hgabka\Doctrine\TranslatableBundle\Filter;

use Doctrine\ORM\Query\Expr;
use Hgabka\Doctrine\Translatable\EventListener\TranslatableListener;
use Hgabka\Doctrine\Translatable\Mapping\MappingException;
use Hgabka\Doctrine\Translatable\Mapping\TranslatableMetadata;
use Hgabka\Doctrine\Translatable\Mapping\TranslationMetadata;
use InvalidArgumentException;
use LogicException;
use OutOfRangeException;
use ReflectionException;
use Sonata\AdminBundle\Filter\Model\FilterData;
use Sonata\AdminBundle\Form\Type\Operator\StringOperatorType;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQuery;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\DoctrineORMAdminBundle\Filter\Filter;
use Sonata\DoctrineORMAdminBundle\Filter\StringFilter;

/**
 * TranslatableFilter
 *
 * @see StringFilter
 */
class TranslatableFilter extends Filter
{
    public const int TRIM_NONE = 0;
    public const int TRIM_LEFT = 1;
    public const int TRIM_RIGHT = 2;
    public const int TRIM_BOTH = self::TRIM_LEFT | self::TRIM_RIGHT;

    public const array CHOICES = [
        StringOperatorType::TYPE_CONTAINS => 'LIKE',
        StringOperatorType::TYPE_STARTS_WITH => 'LIKE',
        StringOperatorType::TYPE_ENDS_WITH => 'LIKE',
        StringOperatorType::TYPE_NOT_CONTAINS => 'NOT LIKE',
        StringOperatorType::TYPE_EQUAL => '=',
        StringOperatorType::TYPE_NOT_EQUAL => '<>',
    ];

    public function __construct(private readonly TranslatableListener $listener)
    {
    }

    /**
     * @param ProxyQuery<object> $query
     *
     * @throws InvalidArgumentException
     * @throws LogicException
     * @throws MappingException
     * @throws ReflectionException
     */
    public function filter(ProxyQueryInterface $query, string $alias, string $field, FilterData $data): void
    {
        if (!$data->hasValue()) {
            return;
        }

        $value = $this->trim((string) $data->getValue());

        if ('' === $value) {
            return;
        }

        $type = $data->getType() ?: StringOperatorType::TYPE_CONTAINS;
        $operator = $this->getOperator($type);

        $entityClass = current($query->getRootEntities());
        $classMetadata = false === $entityClass ? null : $this->listener->getTranslatableMetadata($entityClass);

        if (!$classMetadata instanceof TranslatableMetadata || !$classMetadata->translations || !$classMetadata->targetEntity) {
            throw new LogicException(sprintf('"%s" is not a valid translatable entity.', false === $entityClass ? 'unknown' : $entityClass));
        }

        $transMetadata = $this->listener->getTranslatableMetadata($classMetadata->targetEntity);

        if (!$transMetadata instanceof TranslationMetadata || !$transMetadata->locale) {
            throw new LogicException(sprintf('The translation class of "%s" is not a valid translation entity.', $entityClass));
        }

        // Add inner join
        if (!$this->hasJoin($query, $alias)) {
            $parameterName = $this->getNewParameterName($query);

            $query->innerJoin(
                sprintf('%s.%s', $alias, $classMetadata->translations->name),
                'trans',
                Expr\Join::WITH,
                sprintf('trans.%s = :%s', $transMetadata->locale->name, $parameterName)
            );

            $query->setParameter($parameterName, $this->listener->getCurrentLocale());
        }

        // c.name > '1' => c.name OPERATOR :FIELDNAME
        $parameterName = $this->getNewParameterName($query);

        $or = $query->expr()->orX();

        $or->add(sprintf('%s.%s %s :%s', 'trans', $field, $operator, $parameterName));

        if (StringOperatorType::TYPE_NOT_CONTAINS === $type) {
            $or->add($query->expr()->isNull(sprintf('%s.%s', 'trans', $field)));
        }

        $this->applyWhere($query, $or);

        $query->setParameter($parameterName, sprintf($this->getFormat($type), $value));
    }

    public function isSearchEnabled(): bool
    {
        return (bool) $this->getOption('global_search');
    }

    public function getDefaultOptions(): array
    {
        return [
            'force_case_insensitivity' => false,
            'trim' => self::TRIM_BOTH,
            'allow_empty' => false,
            'global_search' => true,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormOptions(): array
    {
        return [
            'field_type' => $this->getFieldType(),
            'field_options' => $this->getFieldOptions(),
            'label' => $this->getLabel(),
            'operator_type' => StringOperatorType::class,
        ];
    }

    /**
     * The sprintf() pattern wrapped around the searched value for the given operator type.
     */
    private function getFormat(int $type): string
    {
        return match ($type) {
            StringOperatorType::TYPE_EQUAL, StringOperatorType::TYPE_NOT_EQUAL => '%s',
            StringOperatorType::TYPE_STARTS_WITH => '%s%%',
            StringOperatorType::TYPE_ENDS_WITH => '%%%s',
            default => '%%%s%%',
        };
    }

    /**
     * Does the query builder have a translation join
     *
     * @param ProxyQuery<object> $queryBuilder
     */
    private function hasJoin(ProxyQueryInterface $queryBuilder, string $alias): bool
    {
        $joins = $queryBuilder->getDQLPart('join');

        if (!isset($joins[$alias])) {
            return false;
        }

        foreach ($joins[$alias] as $join) {
            if ('trans' === $join->getAlias()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @throws OutOfRangeException
     */
    private function getOperator(int $type): string
    {
        if (!isset(self::CHOICES[$type])) {
            throw new OutOfRangeException(sprintf('The type "%s" is not supported, allowed one are "%s".', $type, implode('", "', array_keys(self::CHOICES))));
        }

        return self::CHOICES[$type];
    }

    private function trim(string $string): string
    {
        $trimMode = $this->getOption('trim', self::TRIM_BOTH);

        if (0 !== ($trimMode & self::TRIM_LEFT)) {
            $string = ltrim($string);
        }

        if (0 !== ($trimMode & self::TRIM_RIGHT)) {
            $string = rtrim($string);
        }

        return $string;
    }
}
