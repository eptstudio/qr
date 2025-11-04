
import React from 'react';
import { motion } from 'framer-motion';
import { Flame, Coffee, Pizza, Salad, IceCream, Wine } from 'lucide-react';

const categories = [
  { id: 1, name: 'Izgara', icon: Flame, image: 'A perfectly grilled steak on a dark plate' },
  { id: 2, name: 'Kahvaltı', icon: Coffee, image: 'A rich and diverse Turkish breakfast spread' },
  { id: 3, name: 'Pizza', icon: Pizza, image: 'A gourmet pizza with fresh basil' },
  { id: 4, name: 'Salatalar', icon: Salad, image: 'A vibrant and healthy green salad in a bowl' },
  { id: 5, name: 'Tatlılar', icon: IceCream, image: 'A decadent slice of chocolate cake with berries' },
  { id: 6, name: 'İçecekler', icon: Wine, image: 'Colorful cocktails on a bar counter' },
];

const CategoryGrid = ({ onSelectCategory }) => {
  return (
    <div className="p-5 pt-0">
      <motion.div
        initial={{ opacity: 0, y: 20 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ delay: 0.3 }}
        className="mb-4"
      >
        <h2 className="text-xl font-semibold text-white">Kategoriler</h2>
      </motion.div>

      <div className="grid grid-cols-2 gap-4">
        {categories.map((category, index) => {
          const Icon = category.icon;
          return (
            <motion.button
              key={category.id}
              initial={{ opacity: 0, scale: 0.9 }}
              animate={{ opacity: 1, scale: 1 }}
              transition={{ delay: 0.4 + index * 0.05 }}
              whileHover={{ scale: 1.05 }}
              whileTap={{ scale: 0.98 }}
              onClick={() => onSelectCategory(category)}
              className="relative aspect-square overflow-hidden rounded-xl shadow-lg group"
            >
              <div className="absolute inset-0 bg-black/50 z-10 group-hover:bg-black/30 transition-colors" />
              <img
                class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                alt={category.name}
               src="https://images.unsplash.com/photo-1595872018818-97555653a011" />
              
              <div className="relative z-20 p-4 flex flex-col items-start justify-end h-full text-white">
                <Icon className="w-7 h-7 mb-2 text-amber-400" />
                <h3 className="font-bold text-lg">{category.name}</h3>
              </div>
            </motion.button>
          );
        })}
      </div>
    </div>
  );
};

export default CategoryGrid;
