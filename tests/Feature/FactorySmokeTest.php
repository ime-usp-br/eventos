<?php

namespace Tests\Feature;

use App\Models\Advisor;
use App\Models\Attachment;
use App\Models\Committee;
use App\Models\CommitteeMember;
use App\Models\Defense;
use App\Models\Event;
use App\Models\Institution;
use App\Models\Kind;
use App\Models\Language;
use App\Models\Location;
use App\Models\Modality;
use App\Models\Registration;
use App\Models\Student;
use App\Models\Thesis;
use App\Models\User;
use Database\Factories\AdvisorFactory;
use Database\Factories\AttachmentFactory;
use Database\Factories\CommitteeFactory;
use Database\Factories\CommitteeMemberFactory;
use Database\Factories\DefenseFactory;
use Database\Factories\EventFactory;
use Database\Factories\InstitutionFactory;
use Database\Factories\KindFactory;
use Database\Factories\LanguageFactory;
use Database\Factories\LocationFactory;
use Database\Factories\ModalityFactory;
use Database\Factories\RegistrationFactory;
use Database\Factories\StudentFactory;
use Database\Factories\ThesisFactory;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactorySmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_domain_factories_persist_real_records()
    {
        $models = [
            'User' => UserFactory::new()->create(),
            'Event' => EventFactory::new()->create(),
            'Defense' => DefenseFactory::new()->create(),
            'Student' => StudentFactory::new()->create(),
            'Advisor' => AdvisorFactory::new()->create(),
            'Committee' => CommitteeFactory::new()->create(),
            'CommitteeMember' => CommitteeMemberFactory::new()->create(),
            'Thesis' => ThesisFactory::new()->create(),
            'Registration' => RegistrationFactory::new()->create(),
            'Attachment' => AttachmentFactory::new()->create(),
            'Location' => LocationFactory::new()->create(),
            'Kind' => KindFactory::new()->create(),
            'Language' => LanguageFactory::new()->create(),
            'Modality' => ModalityFactory::new()->create(),
            'Institution' => InstitutionFactory::new()->create(),
        ];

        $this->assertCount(15, $models);

        foreach ($models as $label => $model) {
            $this->assertTrue($model->exists, "{$label} deveria estar persistido");
            $this->assertNotNull($model->getKey(), "{$label} deveria possuir chave primária");
        }

        $this->assertSame(1, User::whereKey($models['User']->getKey())->count());
        $this->assertSame(1, Event::whereKey($models['Event']->getKey())->count());
        $this->assertSame(1, Defense::whereKey($models['Defense']->getKey())->count());
        $this->assertSame(1, Student::whereKey($models['Student']->getKey())->count());
        $this->assertSame(1, Advisor::whereKey($models['Advisor']->getKey())->count());
        $this->assertSame(1, Committee::whereKey($models['Committee']->getKey())->count());
        $this->assertSame(1, CommitteeMember::whereKey($models['CommitteeMember']->getKey())->count());
        $this->assertSame(1, Thesis::whereKey($models['Thesis']->getKey())->count());
        $this->assertSame(1, Registration::whereKey($models['Registration']->getKey())->count());
        $this->assertSame(1, Attachment::whereKey($models['Attachment']->getKey())->count());
        $this->assertSame(1, Location::whereKey($models['Location']->getKey())->count());
        $this->assertSame(1, Kind::whereKey($models['Kind']->getKey())->count());
        $this->assertSame(1, Language::whereKey($models['Language']->getKey())->count());
        $this->assertSame(1, Modality::whereKey($models['Modality']->getKey())->count());
        $this->assertSame(1, Institution::whereKey($models['Institution']->getKey())->count());

        $this->assertNotNull(
            User::find($models['Event']->cadastradorID),
            'EventFactory deve referenciar um usuário persistente em cadastradorID'
        );
    }
}
