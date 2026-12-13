<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

enum Kinship: string
{
    case Spouse = 'spouse';
    case Parent = 'parent';
    case Child = 'child';
    case ParentInLaw = 'parent_in_law';
    case ChildInLaw = 'child_in_law';
    case Sibling = 'sibling';
    case Grandparent = 'grandparent';
    case Grandchild = 'grandchild';
    case SiblingInLaw = 'sibling_in_law';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Spouse => 'Cónyuge o pareja de hecho',
            self::Parent => 'Padre o madre',
            self::Child => 'Hijo o hija',
            self::ParentInLaw => 'Suegro o suegra',
            self::ChildInLaw => 'Yerno o nuera',
            self::Sibling => 'Hermano o hermana',
            self::Grandparent => 'Abuelo o abuela',
            self::Grandchild => 'Nieto o nieta',
            self::SiblingInLaw => 'Cuñado o cuñada',
            self::Other => 'Otro familiar',
        };
    }

    public function isFirstDegreeOrSpouse(): bool
    {
        return in_array($this, [self::Spouse, self::Parent, self::Child, self::ParentInLaw, self::ChildInLaw], true);
    }
}
