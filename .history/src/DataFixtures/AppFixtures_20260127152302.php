<?php

namespace App\DataFixtures;

use App\Entity\Contact;
use App\Entity\User;
use App\Entity\Recettes;
use App\Entity\Ingredients;
use App\Entity\Mark;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // --- ADMIN PAR DÉFAUT ---
        $admin = new User();
        $admin->setFullName('Administrator');
        $admin->setPseudo('admin');
        $admin->setEmail('admin@example.com');
        $admin->setRoles(['ROLE_ADMIN', 'ROLE_USER']);
        $hashedPassword = $this->passwordHasher->hashPassword($admin, 'admin123');
        $admin->setPassword($hashedPassword);
        $manager->persist($admin);

        // --- USERS ---
        $users = [];
        for ($i = 0; $i < 5; $i++) {
            $user = new User();
            $user->setFullName($faker->name());
            $user->setPseudo($faker->optional()->userName());
            $user->setEmail($faker->unique()->email());
            $user->setRoles(['ROLE_USER']);

            // 🔥 On hash le mot de passe avant flush
            $hashed = $this->passwordHasher->hashPassword($user, 'password');
            $user->setPassword($hashed);

            $users[] = $user;
            $manager->persist($user);
        }

        // --- INGREDIENTS ---
        $ingredients = [];
        for ($i = 1; $i <= 50; $i++) {
            $ingredient = new Ingredients();
            $ingredient->setName($faker->word());
            $ingredient->setPrice($faker->numberBetween(100, 1000));
            $ingredient->setUser($faker->randomElement($users));

            $ingredients[] = $ingredient;
            $manager->persist($ingredient);
        }

        // --- RECETTES ---
        $recettes = [];
        for ($i = 1; $i <= 50; $i++) {
            $recette = new Recettes();
            $recette->setName($faker->sentence(3));
            $recette->setDescription($faker->paragraph());
            $recette->setTime($faker->numberBetween(10, 1440));
            $recette->setPrice($faker->randomFloat(2, 50, 1000));
            $recette->setDifficulty($faker->numberBetween(1, 5));
            $recette->setIsFavorite($faker->boolean());
            $recette->setIsPublic($faker->boolean());
            $recette->setNbrePersonne($faker->numberBetween(1, 50));
            $recette->setUser($faker->randomElement($users));

            // Ajouter entre 1 et 10 ingrédients
            for ($k = 0; $k < mt_rand(1, 10); $k++) {
                $recette->addIngredient($faker->randomElement($ingredients));
            }

            $recettes[] = $recette;
            $manager->persist($recette);
        }

        // --- MARK 
        foreach ($recettes as $recette) {
            $nbMarks = mt_rand(0, 4);

            for ($i = 0; $i < $nbMarks; $i++) {
                $mark = new Mark();
                $mark->setMark(mt_rand(1, 5));
                $mark->setUser($faker->randomElement($users));
                $mark->setRecette($recette);

                $manager->persist($mark);
            }
        }

        //Contact

        for ($i=0; $i < 5; $i++) { 
            
            $contact = new Contact();
            $contact->setFullname($faker->name());
            $contact->setEmail($faker->email());
            $contact->setSujet('Sujet N°'.$i+1 );
            $contact->setMessage($faker->text());

            $manager->persist($contact);
        }
        $manager->flush();
    }
}
