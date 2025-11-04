
import React, { useState } from 'react';
import { Helmet } from 'react-helmet';
import { motion, AnimatePresence } from 'framer-motion';
import { ChevronLeft } from 'lucide-react';
import { Toaster } from '@/components/ui/toaster';
import CategoryGrid from '@/components/CategoryGrid';
import ProductList from '@/components/ProductList';
import SpecialsSection from '@/components/SpecialsSection';

function App() {
  const [selectedCategory, setSelectedCategory] = useState(null);

  return (
    <>
      <Helmet>
        <title>Lezzet Köşesi - QR Menü</title>
        <meta name="description" content="Lezzet Köşesi - Modern ve şık dijital QR menü deneyimi." />
      </Helmet>
      
      <div className="min-h-screen bg-neutral-900 font-sans">
        <Toaster />
        
        <div className="max-w-md mx-auto bg-neutral-800 min-h-screen shadow-2xl shadow-black/50">
          <motion.header
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            className="sticky top-0 z-50 bg-neutral-900/70 backdrop-blur-lg text-white p-5"
          >
            <div className="relative flex items-center justify-center h-10">
              <AnimatePresence>
                {selectedCategory && (
                  <motion.button
                    initial={{ x: -20, opacity: 0 }}
                    animate={{ x: 0, opacity: 1 }}
                    exit={{ x: -20, opacity: 0 }}
                    onClick={() => setSelectedCategory(null)}
                    className="absolute left-0 flex items-center gap-1 text-amber-400 hover:text-amber-300 transition-colors"
                  >
                    <ChevronLeft className="w-6 h-6" />
                    <span className="font-medium text-lg">Geri</span>
                  </motion.button>
                )}
              </AnimatePresence>
              <motion.div layout className="text-center">
                <h1 className="text-2xl font-bold tracking-tight text-amber-400 font-serif">
                  {selectedCategory ? selectedCategory.name : 'Lezzet Köşesi'}
                </h1>
                <p className="text-sm text-neutral-400 -mt-1">
                  {selectedCategory ? 'Seçeneklerimiz' : 'Menümüzü Keşfedin'}
                </p>
              </motion.div>
            </div>
          </motion.header>

          <main>
            <AnimatePresence mode="wait">
              {!selectedCategory ? (
                <motion.div
                  key="main"
                  initial={{ opacity: 0 }}
                  animate={{ opacity: 1 }}
                  exit={{ opacity: 0 }}
                  transition={{ duration: 0.4 }}
                >
                  <SpecialsSection />
                  <CategoryGrid onSelectCategory={setSelectedCategory} />
                </motion.div>
              ) : (
                <motion.div
                  key="products"
                  initial={{ opacity: 0 }}
                  animate={{ opacity: 1 }}
                  exit={{ opacity: 0 }}
                  transition={{ duration: 0.4 }}
                >
                  <ProductList category={selectedCategory} />
                </motion.div>
              )}
            </AnimatePresence>
          </main>
        </div>
      </div>
    </>
  );
}

export default App;
