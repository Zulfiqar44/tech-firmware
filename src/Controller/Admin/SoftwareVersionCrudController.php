<?php

namespace App\Controller\Admin;

use App\Entity\SoftwareVersion;
use App\Repository\SoftwareVersionRepository;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;

class SoftwareVersionCrudController extends AbstractCrudController
{
    public function __construct(private readonly SoftwareVersionRepository $repo) {}

    public static function getEntityFqcn(): string
    {
        return SoftwareVersion::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Software Version')
            ->setEntityLabelInPlural('Software Versions')
            ->setPageTitle(Crud::PAGE_INDEX, 'All Software Versions')
            ->setPageTitle(Crud::PAGE_NEW, 'Add New Software Version')
            ->setPageTitle(Crud::PAGE_EDIT, fn (SoftwareVersion $v) => 'Edit: ' . $v->getName() . ' ' . $v->getSystemVersion())
            ->setDefaultSort(['name' => 'ASC', 'systemVersion' => 'ASC'])
            ->setSearchFields(['name', 'systemVersion', 'systemVersionAlt'])
            ->showEntityActionsInlined()
            ->setHelp(Crud::PAGE_NEW, $this->getHelpText())
            ->setHelp(Crud::PAGE_EDIT, $this->getHelpText());
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(ChoiceFilter::new('name')->setChoices(array_combine(
                $this->repo->findAllNames(),
                $this->repo->findAllNames()
            )))
            ->add(BooleanFilter::new('isLatest')->setLabel('Is Latest Version'));
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();

        yield TextField::new('name')
            ->setLabel('Product Family Name')
            ->setHelp('Examples: <code>MMI Prime CIC</code>, <code>MMI PRO EVO</code>, <code>LCI MMI Prime NBT</code>. Use exactly the same spelling as existing entries.')
            ->setColumns(6);

        yield TextField::new('systemVersion')
            ->setLabel('System Version (with v)')
            ->setHelp('The version string with the leading <code>v</code>. Example: <code>v3.3.7.mmipri.c</code>')
            ->setColumns(6);

        yield TextField::new('systemVersionAlt')
            ->setLabel('System Version Alt (without v)')
            ->setHelp('Same as above but without the leading <code>v</code>. Example: <code>3.3.7.mmipri.c</code>. This is what customers enter in the form.')
            ->setColumns(6);

        yield BooleanField::new('isLatest')
            ->setLabel('Is This the Latest Version?')
            ->setHelp('<strong>⚠ When you set this to YES, all other entries with the same Product Family Name will be automatically set to NO.</strong> Only one entry per product family should be "latest".')
            ->renderAsSwitch(true);

        yield UrlField::new('link')
            ->setLabel('General Download Link')
            ->setHelp('The Google Drive folder URL for the general firmware download. Leave blank if not applicable.')
            ->hideOnIndex()
            ->setColumns(12);

        yield UrlField::new('st')
            ->setLabel('ST Variant Download Link')
            ->setHelp('Download link for devices with ST hardware (CPAA_… HW version). Leave blank if not applicable.')
            ->hideOnIndex()
            ->setColumns(12);

        yield UrlField::new('gd')
            ->setLabel('GD Variant Download Link')
            ->setHelp('Download link for devices with GD hardware (CPAA_G_… HW version). Leave blank if not applicable.')
            ->hideOnIndex()
            ->setColumns(12);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->update(Crud::PAGE_INDEX, Action::EDIT, fn (Action $a) => $a->setIcon('fa fa-pencil')->setLabel('Edit'))
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $a) => $a->setIcon('fa fa-trash')->setLabel('Delete'))
            ->update(Crud::PAGE_INDEX, Action::DETAIL, fn (Action $a) => $a->setIcon('fa fa-eye')->setLabel('View'));
    }

    /**
     * After saving, if this entry was marked as latest, clear others in the same family.
     */
    public function persistEntity(EntityManagerInterface $em, mixed $entityInstance): void
    {
        /** @var SoftwareVersion $entityInstance */
        parent::persistEntity($em, $entityInstance);

        if ($entityInstance->isLatest()) {
            $this->repo->clearLatestForFamily($entityInstance->getName(), $entityInstance->getId());
        }
    }

    public function updateEntity(EntityManagerInterface $em, mixed $entityInstance): void
    {
        /** @var SoftwareVersion $entityInstance */
        parent::updateEntity($em, $entityInstance);

        if ($entityInstance->isLatest()) {
            $this->repo->clearLatestForFamily($entityInstance->getName(), $entityInstance->getId());
        }
    }

    private function getHelpText(): string
    {
        return <<<HTML
        <div class="alert alert-info mb-3">
            <strong>Tips for adding a new firmware version:</strong>
            <ul class="mb-0 mt-1">
                <li>Copy the <em>Product Family Name</em> exactly from an existing entry (same spelling, same capitals).</li>
                <li>The <em>System Version Alt</em> is what customers type into the download form — it must match exactly.</li>
                <li>If this is the newest release, toggle <em>Is Latest Version</em> to YES. All older entries in the same product family will be automatically updated.</li>
                <li>Leave download links blank if they don't apply to this variant.</li>
            </ul>
        </div>
        HTML;
    }
}
