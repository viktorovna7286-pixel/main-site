const apartmentFRooms = [
  { room: "Гостиная", ids: ["7060-retouched", "7038-retouched", "7053-retouched", "7068-retouched", "7043", "6767"] },
  { room: "Кухня", ids: ["7108-retouched-ai", "7075-clean-rings", "7095", "7092-retouched", "7111", "7135"] },
  { room: "Лестница и холл", ids: ["7143", "7148", "7151", "7214", "6704", "7153", "7211"] },
  { room: "Спальня", ids: ["7181-finished", "7179-fine-weave", "6746", "7192", "7189", "7203", "7193"] },
  { room: "Санузлы", ids: ["7117-retouched-ai", "7113-retouched-ai", "6791-ai", "7120-ai", "bathroom-retouched", "upper-bathroom-wide", "6726-ai", "6714", "7237", "7235"] },
  { room: "Другие комнаты", ids: ["7263", "6692", "7272"] },
  { room: "Инженерия", ids: ["7085", "6697"] }
];

const apartmentFProcessPhotos = [
  {
    "id": "stage-2993-selected",
    "room": "Основание и тёплый пол",
    "description": "Подготовка основания пола у окна",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-2993-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-2993-selected-preview.webp"
  },
  {
    "id": "stage-2992-selected",
    "room": "Основание и тёплый пол",
    "description": "Выравнивание засыпки у остекления",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-2992-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-2992-selected-preview.webp"
  },
  {
    "id": "stage-3002-selected",
    "room": "Основание и тёплый пол",
    "description": "Контуры тёплого пола до устройства стяжки",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3002-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3002-selected-preview.webp"
  },
  {
    "id": "stage-3003-selected",
    "room": "Инженерия и потолки",
    "description": "Разводка коммуникаций до закрытия потолка",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3003-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3003-selected-preview.webp"
  },
  {
    "id": "stage-3004-selected",
    "room": "Инженерия и потолки",
    "description": "Каркас потолка и открытые коммуникации",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3004-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3004-selected-preview.webp"
  },
  {
    "id": "stage-3028-selected",
    "room": "Инженерия и потолки",
    "description": "Листовая обшивка потолка с обработанными швами",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3028-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3028-selected-preview.webp"
  },
  {
    "id": "stage-3074-selected",
    "room": "Инженерия и потолки",
    "description": "Потолочная ниша и выводы под светильники",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3074-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3074-selected-preview.webp"
  },
  {
    "id": "stage-3046-selected",
    "room": "Подготовка и облицовка санузлов",
    "description": "Выводы сантехники до облицовки",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3046-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3046-selected-preview.webp"
  },
  {
    "id": "stage-3044-selected",
    "room": "Подготовка и облицовка санузлов",
    "description": "Подготовка стен и потолка санузла",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3044-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3044-selected-preview.webp"
  },
  {
    "id": "stage-3048-selected",
    "room": "Подготовка и облицовка санузлов",
    "description": "Напольная облицовка во время работ",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3048-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3048-selected-preview.webp"
  },
  {
    "id": "stage-3051-selected",
    "room": "Подготовка и облицовка санузлов",
    "description": "Тёмная плитка в зоне душевой",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3051-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3051-selected-preview.webp"
  },
  {
    "id": "stage-3078-selected",
    "room": "Подготовка и облицовка санузлов",
    "description": "Тёмная облицовка и установленный подвесной унитаз",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3078-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3078-selected-preview.webp"
  },
  {
    "id": "stage-3052-selected",
    "room": "Стены и чистовой пол",
    "description": "Проверка стены направленным рабочим светом",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3052-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3052-selected-preview.webp"
  },
  {
    "id": "stage-3062-selected",
    "room": "Стены и чистовой пол",
    "description": "Рельефная панель на стене",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3062-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3062-selected-preview.webp"
  },
  {
    "id": "stage-3071-selected",
    "room": "Стены и чистовой пол",
    "description": "Уложенное покрытие пола у выхода к окну",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3071-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3071-selected-preview.webp"
  },
  {
    "id": "stage-3054-selected",
    "room": "Лестница и свет",
    "description": "Лестница на этапе отделки, до установки ограждения",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3054-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3054-selected-preview.webp"
  },
  {
    "id": "stage-3066-selected",
    "room": "Лестница и свет",
    "description": "Проверка подсветки на лестнице во время отделки",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3066-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3066-selected-preview.webp"
  },
  {
    "id": "stage-3076-selected",
    "room": "Лестница и свет",
    "description": "Ступени с подсветкой и стеклянным ограждением",
    "phase": "Этапы ремонта",
    "src": "assets/apartment-f/editorial/stage-3076-selected.webp",
    "thumb": "assets/apartment-f/editorial/stage-3076-selected-preview.webp"
  }
];
