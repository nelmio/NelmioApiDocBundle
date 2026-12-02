<?php

/*
 * This file is part of the NelmioApiDocBundle package.
 *
 * (c) Nelmio
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Nelmio\ApiDocBundle\ModelDescriber;

use Nelmio\ApiDocBundle\Describer\ModelRegistryAwareInterface;
use Nelmio\ApiDocBundle\Describer\ModelRegistryAwareTrait;
use Nelmio\ApiDocBundle\Model\Model;
use Nelmio\ApiDocBundle\ModelDescriber\Annotations\AnnotationsReader;
use Nelmio\ApiDocBundle\OpenApiPhp\ModelRegister;
use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use Nelmio\ApiDocBundle\Util\LegacyTypeConverter;
use OpenApi\Contracts\AttributeInterface;
use OpenApi\Spec as OA;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormConfigInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Form\ResolvedFormTypeInterface;
use Symfony\Component\TypeInfo\Type\ObjectType;

/**
 * @internal
 */
final class FormModelDescriber implements ModelDescriberInterface, ModelRegistryAwareInterface
{
    use ModelRegistryAwareTrait;

    private FormFactoryInterface $formFactory;

    /**
     * @var string[]
     */
    private array $mediaTypes;
    private bool $useValidationGroups;
    private bool $isFormCsrfExtensionEnabled;

    /**
     * @param string[] $mediaTypes
     */
    public function __construct(
        FormFactoryInterface $formFactory,
        array $mediaTypes,
        bool $useValidationGroups,
        bool $isFormCsrfExtensionEnabled,
    ) {
        $this->formFactory = $formFactory;
        $this->mediaTypes = $mediaTypes;
        $this->useValidationGroups = $useValidationGroups;
        $this->isFormCsrfExtensionEnabled = $isFormCsrfExtensionEnabled;
    }

    public function describe(Model $model, OA\Schema $schema): void
    {
        $type = $model->getTypeInfo();
        if (!$type instanceof ObjectType) {
            return;
        }

        $class = $type->getClassName();

        $annotationsReader = new AnnotationsReader(
            $this->modelRegistry,
            $this->mediaTypes,
            $this->useValidationGroups
        );
        $classResult = $annotationsReader->updateDefinition(new \ReflectionClass($class), $schema);

        if (!$classResult) {
            return;
        }

        $schema->type = 'object';

        $form = $this->formFactory->create($class, null, $model->getOptions());
        $this->parseForm($schema, $form);
    }

    public function supports(Model $model): bool
    {
        return $model->getTypeInfo() instanceof ObjectType
            && is_a($model->getTypeInfo()->getClassName(), FormTypeInterface::class, true);
    }

    private function parseForm(OA\Schema $schema, FormInterface $form): void
    {
        foreach ($form as $name => $child) {
            $config = $child->getConfig();

            // This field must not be documented
            if ($config->hasOption('documentation') && false === $config->getOption('documentation')) {
                continue;
            }
            $property = Util::getPropertySchema($schema, $name);

            if ($config->getRequired()) {
                $required = $schema->required ?? [];
                $required[] = $name;

                $schema->required = $required;
            }

            if ($config->hasOption('documentation')) {
                if (\is_array($documentation = $config->getOption('documentation'))) {
                    $this->mergeDocumentation($property, $documentation);
                }

                // Parse inner #[Model] attributes
                $modelRegister = new ModelRegister($this->modelRegistry, $this->mediaTypes);
                $modelRegister($property);
            }

            if (null !== $property->type || null !== $property->ref) {
                continue; // Type manually defined
            }

            $this->findFormType($config, $property);
        }

        if ($this->isFormCsrfExtensionEnabled && true === $form->getConfig()->getOption('csrf_protection')) {
            $tokenFieldName = $form->getConfig()->getOption('csrf_field_name');

            $property = Util::getPropertySchema($schema, $tokenFieldName);
            $property->type = 'string';
            $property->description = 'CSRF token';

            $schema->required ??= [];
            $schema->required[] = $tokenFieldName;
        }
    }

    /**
     * Merges the `documentation` option of a form field into the schema of its property.
     *
     * The option holds the fields of a schema, as an OpenAPI array (`'$ref'`, `'x-foo'`, ...) or keyed by the
     * names of the schema attribute (`'ref'`, `'x'`, ...); attributes (`#[Model]`, `OA\Schema`, ...) are taken as they are.
     *
     * @param mixed[] $documentation
     */
    private function mergeDocumentation(OA\Schema $property, array $documentation): void
    {
        $data = [];
        foreach ($documentation as $field => $value) {
            if ($value instanceof AttributeInterface && property_exists($property, $field)) {
                Util::modifyAnnotationValue($property, $field, $value);

                continue;
            }

            if ('ref' === $field) {
                $field = '$ref';
            }

            if ('x' === $field && \is_array($value)) {
                foreach ($value as $name => $extension) {
                    $data['x-'.$name] = $extension;
                }

                continue;
            }

            $data[$field] = $value;
        }

        if ([] !== $data) {
            Util::merge($property, $data);
        }
    }

    /**
     * Finds and sets the schema type on $property based on $config info.
     */
    private function findFormType(FormConfigInterface $config, OA\Schema $property): void
    {
        $type = $config->getType();

        if (null === $builtinFormType = $this->getBuiltinFormType($type)) {
            // if form type is not builtin in Form component.
            $model = new Model(
                LegacyTypeConverter::createType(\get_class($type->getInnerType())),
                null,
                $config->getOptions()
            );

            $ref = $this->modelRegistry->register($model);
            // We need to use allOf for description and title to be displayed
            if ($config->hasOption('documentation') && [] !== $config->getOption('documentation')) {
                $property->oneOf = [new OA\Schema(ref: $ref)];
            } else {
                $property->ref = $ref;
            }

            return;
        }

        do {
            $blockPrefix = $builtinFormType->getBlockPrefix();

            if ('text' === $blockPrefix) {
                $property->type = 'string';

                break;
            }

            if ('number' === $blockPrefix) {
                $property->type = 'number';

                break;
            }

            if ('integer' === $blockPrefix) {
                $property->type = 'integer';

                break;
            }

            if ('date' === $blockPrefix) {
                $property->type = 'string';
                $property->format = 'date';

                break;
            }

            if ('datetime' === $blockPrefix) {
                $property->type = 'string';
                $property->format = 'date-time';

                break;
            }

            if ('choice' === $blockPrefix) {
                if (true === $config->getOption('multiple')) {
                    $property->type = 'array';
                } else {
                    $property->type = 'string';
                }
                if ([] !== $choices = $config->getOption('choices')) {
                    $enums = array_values($choices);
                    if ($this->isNumbersArray($enums)) {
                        $type = 'number';
                    } elseif ($this->isBooleansArray($enums)) {
                        $type = 'boolean';
                    } else {
                        $type = 'string';
                    }

                    if (true === $config->getOption('multiple')) {
                        $property->items = new OA\Schema(type: $type, enum: $enums);
                    } else {
                        $property->type = $type;
                        $property->enum = $enums;
                    }
                }

                break;
            }

            if ('checkbox' === $blockPrefix) {
                $property->type = 'boolean';

                break;
            }

            if ('password' === $blockPrefix) {
                $property->type = 'string';
                $property->format = 'password';

                break;
            }

            if ('repeated' === $blockPrefix) {
                $property->type = 'object';
                $property->required = [$config->getOption('first_name'), $config->getOption('second_name')];
                $subType = $config->getOption('type');

                foreach (['first', 'second'] as $subField) {
                    $subName = $config->getOption($subField.'_name');
                    $subForm = $this->formFactory->create($subType, null, array_merge($config->getOption('options'), $config->getOption($subField.'_options')));

                    $this->findFormType($subForm->getConfig(), Util::getPropertySchema($property, $subName));
                }

                break;
            }

            if ('collection' === $blockPrefix) {
                $subType = $config->getOption('entry_type');
                $subOptions = $config->getOption('entry_options');
                $subForm = $this->formFactory->create($subType, null, $subOptions);

                $property->type = 'array';
                $property->items = new OA\Schema();

                $this->findFormType($subForm->getConfig(), $property->items);

                break;
            }

            // The DocumentType is bundled with the DoctrineMongoDBBundle
            if ('entity' === $blockPrefix || 'document' === $blockPrefix) {
                $entityClass = $config->getOption('class');

                if (true === $config->getOption('multiple')) {
                    $property->format = \sprintf('[%s id]', $entityClass);
                    $property->type = 'array';
                    $property->items = new OA\Schema(type: 'string');
                } else {
                    $property->type = 'string';
                    $property->format = \sprintf('%s id', $entityClass);
                }

                break;
            }
        } while ($builtinFormType = $builtinFormType->getParent());
    }

    /**
     * @param mixed[] $array
     *
     * @return bool true if $array contains only numbers, false otherwise
     */
    private function isNumbersArray(array $array): bool
    {
        foreach ($array as $item) {
            if (!is_numeric($item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param mixed[] $array
     *
     * @return bool true if $array contains only booleans, false otherwise
     */
    private function isBooleansArray(array $array): bool
    {
        foreach ($array as $item) {
            if (!\is_bool($item)) {
                return false;
            }
        }

        return true;
    }

    private function getBuiltinFormType(ResolvedFormTypeInterface $type): ?ResolvedFormTypeInterface
    {
        do {
            $class = \get_class($type->getInnerType());

            if (FormType::class === $class) {
                return null;
            }

            if ('entity' === $type->getBlockPrefix() || 'document' === $type->getBlockPrefix()) {
                return $type;
            }

            if (str_starts_with($class, 'Symfony\Component\Form\Extension\Core\Type\\')) {
                return $type;
            }
        } while ($type = $type->getParent());

        return null;
    }
}
