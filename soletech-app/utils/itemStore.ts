import { create } from "zustand"
import AsyncStorage from "@react-native-async-storage/async-storage"

export interface Item {
  id: number
  name: string
  description: string
  material: string
  category: string
  type: string
  price: number
  stock: number
  sale: number
  colors: string[]
  sizes: string[]
  image?: string 
  images: string[]
  sold: number
  status: "Active" | "Inactive"
  wholesale_tiers?: {
    tiers_id: number
    min_quantity: number
    max_quantity: number
    wholesale_discount: number
    created_at: string
  }[]  
  // ✅ Add this optional property:
  keep_existing_images?: string[]
}

interface ItemStore {
  items: Item[]
  loading: boolean
  fetchItems: () => Promise<void>
  fetchItemById: (id: number) => Promise<Item | null>
  addItem: (item: Omit<Item, "id" | "sold" | "status">) => Promise<void>
  updateItem: (id: number, item: Partial<Item>) => Promise<void>
  deleteItem: (id: number) => Promise<void>
}

export const useItemStore = create<ItemStore>((set) => ({
  items: [],
  loading: false,

  // ✅ Fetch all items (you can later adjust the endpoint)
  fetchItems: async () => {
    set({ loading: true });
    try {
      const response = await fetch("http://192.168.1.10:8000/api/get_item.php"); // ✅ Use your mobile endpoint
      if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);

      const data = await response.json();

      // ✅ Handle cases where data is wrapped (e.g. { success: true, data: [...] })
      const itemsArray = Array.isArray(data)
        ? data
        : Array.isArray(data.data)
          ? data.data
          : [];

      const parsedItems: Item[] = itemsArray.map((raw: any) => ({
        id: Number(raw.shoe_id),
        name: raw.shoe_name,
        description: raw.shoe_description,
        material: raw.shoe_material,
        category: raw.shoe_category,
        type: raw.shoe_type,
        price: Number(raw.shoe_price),
        stock: Number(raw.shoe_stock),
        sale: Number(raw.shoe_sale),
        colors: parseArray(raw.shoe_color),
        sizes: parseArray(raw.shoe_size),
        images: [],
        sold: 0,
        status: raw.shoe_status === "Active" ? "Active" : "Inactive",
        wholesale_tiers: raw.wholesale_tiers || [],
      }));

      set({ items: parsedItems, loading: false });
    } catch (error) {
      console.error("Error fetching items:", error);
      set({ loading: false });
    }
  },


  // ✅ Fetch a single item by ID
  fetchItemById: async (id) => {
    try {
      const res = await fetch(`http://192.168.1.10:8000/api/get_item.php?shoe_id=${id}`)
      const data = await res.json()

      if (data.error) {
        console.error("Failed to load item:", data.error)
        return null
      }

      const item: Item = {
        id: Number(data.shoe_id),
        name: data.shoe_name,
        description: data.shoe_description,
        material: data.shoe_material,
        category: data.shoe_category,
        type: data.shoe_type,
        price: Number(data.shoe_price),
        stock: Number(data.shoe_stock),
        sale: Number(data.shoe_sale),
        colors: parseArray(data.shoe_color),
        sizes: parseArray(data.shoe_size),
        image: data.shoe_image || "",
        images: [],
        sold: 0,
        status: data.shoe_status === "Active" ? "Active" : "Inactive",
        wholesale_tiers: data.wholesale_tiers || [],
      }

      return item
    } catch (error) {
      console.error("Error fetching item details:", error)
      return null
    }
  },

  // ✅ Add a new item
  addItem: async (item) => {
    try {
      // 1️⃣ Get user ID from AsyncStorage (dynamic seller)
      const userDataStr = await AsyncStorage.getItem("userData")
      if (!userDataStr) throw new Error("User not logged in")

      const userObj = JSON.parse(userDataStr)
      const userId = userObj.user_id ?? userObj.id ?? null

      if (!userId) throw new Error("Invalid user ID")

      // 2️⃣ Build FormData for backend
      const formData = new FormData()
      formData.append("name", item.name)
      formData.append("description", item.description)
      formData.append("material", item.material)
      formData.append("category", item.category)
      formData.append("type", item.type)
      formData.append("price", item.price.toString())
      formData.append("stock", item.stock.toString())
      formData.append("sale", item.sale.toString())
      formData.append("colors", JSON.stringify(item.colors))
      formData.append("sizes", JSON.stringify(item.sizes))
      formData.append("seller_id", userId.toString()) // ✅ Dynamic seller_id
      formData.append("wholesale_tiers", JSON.stringify(item.wholesale_tiers))

      // 3️⃣ Handle multiple images upload
      if (item.images && item.images.length > 0) {
        item.images.forEach((uri, index) => {
          const filename = uri.split("/").pop()
          const match = /\.(\w+)$/.exec(filename!)
          const type = match ? `image/${match[1]}` : `image`
          formData.append(`images[]`, {
            uri,
            name: filename,
            type,
          } as any)
        })
      }

      // 4️⃣ Send to backend
      const response = await fetch("http://192.168.1.10:8000/api/add_item.php", {
        method: "POST",
        body: formData,
        headers: { Accept: "application/json" },
      })

      const result = await response.json()
      if (!result.success) {
        alert(result.message || "Failed to add item")
        return
      }

      alert("Item added successfully!")
    } catch (error) {
      console.error("Error adding item:", error)
      alert("Something went wrong while adding the item")
    }
  },

  // inside useItemStore

  updateItem: async (id: number, updates: Partial<Item>) => {
    try {
      // === 1. Retrieve user info from AsyncStorage ===
      const userDataStr = await AsyncStorage.getItem("userData");
      if (!userDataStr) throw new Error("User not logged in");

      const userObj = JSON.parse(userDataStr);
      const userId = userObj.user_id ?? userObj.id;
      if (!userId) throw new Error("Invalid user ID");

      // === 2. Build FormData for PHP backend ===
      const formData = new FormData();
      formData.append("shoe_id", id.toString());
      formData.append("seller_id", userId.toString());
      formData.append("name", updates.name ?? "");
      formData.append("description", updates.description ?? "");
      formData.append("material", updates.material ?? "");
      formData.append("category", updates.category ?? "");
      formData.append("type", updates.type ?? "");
      formData.append("price", (updates.price ?? 0).toString());
      formData.append("stock", (updates.stock ?? 0).toString());
      formData.append("sale", (updates.sale ?? 0).toString());
      formData.append("colors", JSON.stringify(updates.colors ?? []));
      formData.append("sizes", JSON.stringify(updates.sizes ?? []));
      formData.append("wholesale_tiers", JSON.stringify(updates.wholesale_tiers ?? []));

      // === 3. Keep existing images (if user didn't delete them) ===
      if (updates.keep_existing_images?.length) {
        formData.append("keep_existing_images", JSON.stringify(updates.keep_existing_images));
      }

      // === 4. Attach new images (if user selected any) ===
      if (updates.images?.length) {
        updates.images.forEach((uri, index) => {
          if (typeof uri === "string" && uri.startsWith("file")) {
            const filename = uri.split("/").pop() || `image_${index}.jpg`;
            const extMatch = /\.(\w+)$/.exec(filename);
            const type = extMatch ? `image/${extMatch[1]}` : "image/jpeg";

            formData.append("images[]", {
              uri,
              name: filename,
              type,
            } as any);
          }
        });
      }

      // === 5. Send to backend ===
      const response = await fetch("http://192.168.1.10:8000/api/update_item_mobile.php", {
        method: "POST",
        body: formData,
        headers: {
          Accept: "application/json",
        },
      });

      // === 6. Parse result ===
      const result = await response.json();
      console.log("Update response:", result);

      if (!result.success) {
        alert(result.message || "Failed to update item");
        return;
      }

      // === 7. Update local store ===
      set((state) => ({
        items: state.items.map((item) =>
          item.id === id ? { ...item, ...updates, images: result.images ?? item.images } : item
        ),
      }));

      alert("✅ Item updated successfully!");
    } catch (error) {
      console.error("Error updating item:", error);
      alert("Something went wrong while updating the item.");
    }
  },




  deleteItem: async (id) => {
    try {
      set((state: ItemStore) => ({
        items: state.items.filter((item) => item.id !== id),
      }))
    } catch (error) {
      console.error("Error deleting item:", error)
    }
  },
}))

// ✅ Helper to safely parse colors/sizes
function parseArray(value: any): string[] {
  if (!value) return []
  if (Array.isArray(value)) return value
  if (typeof value === "string") {
    try {
      const parsed = JSON.parse(value)
      if (Array.isArray(parsed)) return parsed
      return value.split(",").map((v) => v.trim())
    } catch {
      return value.split(",").map((v) => v.trim())
    }
  }
  return []
}
