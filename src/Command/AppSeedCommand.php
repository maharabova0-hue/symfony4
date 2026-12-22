<?php

namespace App\Command;

use App\Entity\Product;
use App\Entity\Warehouse;
use App\Repository\ProductRepository;
use App\Repository\WarehouseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Заполняет базу демонстрационными складами и товарами.
 *
 * Запуск: php bin/console app:seed
 */
#[AsCommand(
    name: 'app:seed',
    description: 'Заполняет базу демонстрационными складами и товарами',
)]
class AppSeedCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ProductRepository $productRepository,
        private readonly WarehouseRepository $warehouseRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Повторный запуск не создаёт дубликаты товаров
        $existingCount = $this->productRepository->count([]);

        if ($existingCount > 0) {
            $io->warning(sprintf('В базе уже есть товары (%d шт.). Демо-данные повторно не добавляются.', $existingCount));

            return Command::SUCCESS;
        }

        // 1. Склады: название => адрес
        $warehousesData = [
            'Центральный склад' => 'г. Москва, ул. Складская, д. 12, стр. 1',
            'Северный склад' => 'г. Санкт-Петербург, пр. Обуховской Обороны, д. 120',
            'Южный распределительный центр' => 'г. Краснодар, ул. Товарная, д. 7',
        ];

        /** @var array<string, Warehouse> $warehouses */
        $warehouses = [];

        foreach ($warehousesData as $name => $address) {
            // Если склад с таким названием уже есть — используем его
            $warehouse = $this->warehouseRepository->findOneBy(['name' => $name]);

            if (null === $warehouse) {
                $warehouse = new Warehouse();
                $warehouse->setName($name);
                $this->entityManager->persist($warehouse);
            }

            $warehouse->setAddress($address);
            $warehouses[$name] = $warehouse;
        }

        // 2. Товары: [название, описание, цена, вес, склад]
        $productsData = [
            [
                'Ноутбук Lenovo ThinkPad',
                'Бизнес-ноутбук с 14-дюймовым экраном, 16 ГБ оперативной памяти и SSD на 512 ГБ.',
                89990.00,
                1.4,
                'Центральный склад',
            ],
            [
                'Смартфон Samsung Galaxy',
                'Смартфон с 6,4-дюймовым AMOLED-экраном, камерой 50 Мп и аккумулятором 5000 мА·ч.',
                54990.00,
                0.168,
                'Центральный склад',
            ],
            [
                'Монитор Dell 27"',
                'Офисный монитор с разрешением 2560×1440, IPS-матрицей и регулировкой высоты.',
                32990.00,
                5.6,
                'Центральный склад',
            ],
            [
                'Клавиатура Logitech',
                'Беспроводная клавиатура с тихими клавишами и раскладкой для Windows и macOS.',
                5490.00,
                0.78,
                'Центральный склад',
            ],
            [
                'Кофемашина DeLonghi',
                'Автоматическая кофемашина для офиса с встроенной кофемолкой и капучинатором.',
                42990.00,
                9.5,
                'Северный склад',
            ],
            [
                'Офисное кресло Ergo',
                'Эргономичное кресло с поясничной поддержкой, регулировкой подлокотников и наклона.',
                18900.00,
                14.2,
                'Северный склад',
            ],
            [
                'Внешний SSD 1 ТБ',
                'Портативный твердотельный накопитель USB 3.2 для резервных копий и переноса данных.',
                8990.00,
                0.05,
                'Северный склад',
            ],
            [
                'Принтер HP LaserJet',
                'Лазерный принтер для небольшого офиса с двусторонней печатью и Wi-Fi.',
                27490.00,
                8.3,
                'Южный распределительный центр',
            ],
            [
                'Мышь беспроводная',
                'Компактная беспроводная мышь с оптическим сенсором и тихими кнопками.',
                2490.00,
                0.12,
                'Южный распределительный центр',
            ],
            [
                'Настольная лампа',
                'Светодиодная лампа с регулировкой яркости и цветовой температуры.',
                3190.00,
                1.2,
                'Южный распределительный центр',
            ],
        ];

        foreach ($productsData as [$name, $description, $price, $weight, $warehouseName]) {
            $product = new Product();
            $product
                ->setName($name)
                ->setDescription($description)
                ->setPrice($price)
                ->setWeight($weight)
                ->setWarehouse($warehouses[$warehouseName]);

            $this->entityManager->persist($product);
        }

        $this->entityManager->flush();

        $io->success(sprintf(
            'Демо-данные добавлены: складов — %d, товаров — %d.',
            count($warehouses),
            count($productsData)
        ));

        return Command::SUCCESS;
    }
}
